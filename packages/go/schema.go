package auditor

import (
	"context"
	"maps"
	"regexp"
	"slices"
	"strings"

	"go.laravel.com/db"
)

// SchemaScope inspects base tables visible on the default connection's writer.
// Alias labels the connection and Scope labels the namespace and approval policy.
// AllowTable approves a table and its structural identifiers for publication.
type SchemaScope struct {
	Alias      string
	Scope      string
	AllowTable func(schema, table string) bool
}

var catalogName = regexp.MustCompile(`^[a-zA-Z_][a-zA-Z0-9_$]{0,127}$`)
var catalogType = regexp.MustCompile(`^[a-zA-Z][a-zA-Z0-9_ .(),\[\]]{0,127}$`)

func (s SchemaScope) collect(ctx context.Context) evidenceSection {
	if !safeLabel(s.Alias) || !safeLabel(s.Scope) || s.AllowTable == nil {
		return unavailable("go-writer-catalog", "failed", "collection_failed")
	}
	conn := db.From(ctx)
	if conn == nil || conn.Pool() == nil {
		return unavailable("go-writer-catalog:"+s.Alias+":"+s.Scope, "failed", "collection_failed")
	}
	return s.inspect(ctx, conn.Writer())
}

type catalogColumn struct {
	Name       string
	NativeType string
	Nullable   bool
	Generated  bool
	Hidden     bool
}

type catalogIndex struct {
	Name            string
	Column          *string
	IsUnique        bool
	IsPrimary       bool
	Unrepresentable bool
}

const sqliteColumns = `select c.name, c.type as native_type,
	not ("notnull" or (pk > 0 and (t.wr or t.strict or
		(pk = 1 and lower(c.type) = 'integer' and not exists
		(select 1 from pragma_index_list(?, 'main') where origin = 'pk'))))) as nullable,
	hidden in (2, 3) as generated, hidden = 1 as hidden
	from pragma_table_xinfo(?, 'main') c join pragma_table_list t on t.schema = 'main' and t.name = ? order by cid`
const postgresColumns = `select a.attname as name, format_type(a.atttypid, a.atttypmod) as native_type,
	not (a.attnotnull or ty.typnotnull) as nullable, a.attgenerated <> '' as generated, false as hidden
	from pg_attribute a join pg_type ty on ty.oid = a.atttypid
	join pg_class t on t.oid = a.attrelid join pg_namespace n on n.oid = t.relnamespace
	where n.nspname = ? and t.relname = ? and a.attnum > 0 and not a.attisdropped order by a.attnum`
const mysqlColumns = `select column_name as name, column_type as native_type, is_nullable = 'YES' as nullable,
	coalesce(generation_expression, '') <> '' as generated, lower(extra) like '%invisible%' as hidden
	from information_schema.columns where table_schema = database() and table_name = ? order by ordinal_position`

const sqliteIndexes = `select l.name, c.name as "column", l."unique" as is_unique,
	l.origin = 'pk' as is_primary, l.partial <> 0 as unrepresentable
	from pragma_index_list(?, 'main') l join pragma_index_info(l.name, 'main') c order by l.name, c.seqno`
const postgresIndexes = `select ix.relname as name, a.attname as "column", i.indisunique as is_unique,
	i.indisprimary as is_primary, (i.indpred is not null or i.indexprs is not null or
	i.indnatts <> i.indnkeyatts or not i.indisvalid) as unrepresentable
	from pg_index i join pg_class t on t.oid = i.indrelid join pg_namespace n on n.oid = t.relnamespace
	join pg_class ix on ix.oid = i.indexrelid cross join lateral unnest(i.indkey::int2[]) with ordinality as k(num, ord)
	left join pg_attribute a on a.attrelid = i.indrelid and a.attnum = k.num
	where n.nspname = ? and t.relname = ? order by ix.relname, k.ord`
const mysqlIndexes = "select index_name as name, column_name as `column`, non_unique = 0 as is_unique, " +
	"index_name = 'PRIMARY' as is_primary, sub_part is not null as unrepresentable " +
	"from information_schema.statistics where table_schema = database() and table_name = ? order by index_name, seq_in_index"

func (s SchemaScope) inspect(ctx context.Context, conn *db.DB) evidenceSection {
	dialect := conn.Dialect()
	driver := dialect.String()
	if dialect == db.Postgres {
		driver = "pgsql"
	}
	scope := "go-writer-catalog:" + s.Alias + ":" + s.Scope
	failed := unavailable(scope, "failed", "collection_failed")
	if dialect != db.Postgres && dialect != db.MySQL && dialect != db.MariaDB && dialect != db.SQLite {
		return unavailable(scope, "unsupported", "unsupported_capability")
	}
	ctx, cancel := context.WithTimeout(conn.Context(ctx), evidenceTimeout)
	defer cancel()
	builder := conn.Schema()
	tables, err := builder.Tables(ctx)
	if err != nil {
		return failed
	}
	section := observed(scope)
	for _, table := range tables {
		schema := ""
		if dialect == db.Postgres {
			schema = table.Schema
		}
		if !s.approved(schema, table.Name) {
			section.markPartial("redacted")
			continue
		}
		base := record{"connection": s.Alias, "driver": driver, "schema": nullableString(schema), "table": table.Name}
		section.Records = append(section.Records, schemaRecord(base, "table", nil))
		if !s.inspectTable(ctx, builder, &section, base, table, dialect) {
			return failed
		}
	}
	return section
}

func schemaRecord(base record, kind string, fields record) record {
	r := maps.Clone(base)
	maps.Copy(r, fields)
	r["kind"] = kind
	return r
}

func (s SchemaScope) approved(schema, table string) bool {
	return catalogName.MatchString(table) && (schema == "" || catalogName.MatchString(schema)) && s.AllowTable(schema, table)
}

func (s SchemaScope) inspectTable(ctx context.Context, builder *db.SchemaBuilder, section *evidenceSection, base record, table db.TableInfo, dialect db.Dialect) bool {
	name := table.Name
	lookup := name
	var columns []catalogColumn
	var indexes []catalogIndex
	var err error
	switch dialect {
	case db.SQLite:
		columns, err = db.Select[catalogColumn](ctx, sqliteColumns, name, name, name)
	case db.Postgres:
		lookup = table.Schema + "." + name
		columns, err = db.Select[catalogColumn](ctx, postgresColumns, table.Schema, name)
	default:
		columns, err = db.Select[catalogColumn](ctx, mysqlColumns, name)
	}
	if err != nil {
		return false
	}
	known := make(map[string]bool, len(columns))
	for _, column := range columns {
		if !catalogName.MatchString(column.Name) || !catalogType.MatchString(column.NativeType) {
			section.markPartial("redacted")
			continue
		}
		known[column.Name] = true
		section.Records = append(section.Records, schemaRecord(base, "column", record{
			"name": column.Name, "native_type": column.NativeType, "nullable": column.Nullable,
			"generated": column.Generated, "hidden": column.Hidden,
		}))
	}
	switch dialect {
	case db.SQLite:
		indexes, err = db.Select[catalogIndex](ctx, sqliteIndexes, name)
		if err == nil && !slices.ContainsFunc(indexes, func(i catalogIndex) bool { return i.IsPrimary }) {
			keys, keyErr := db.Select[string](ctx, "select name from pragma_table_xinfo(?, 'main') where pk > 0 order by pk", name)
			err = keyErr
			if len(keys) > 0 && !slices.ContainsFunc(indexes, func(i catalogIndex) bool { return i.Name == "primary" }) {
				for _, key := range keys {
					indexes = append(indexes, catalogIndex{Name: "primary", Column: &key, IsUnique: true, IsPrimary: true})
				}
			} else if len(keys) > 0 {
				section.markPartial("ambiguous_identity")
			}
		}
	case db.Postgres:
		indexes, err = db.Select[catalogIndex](ctx, postgresIndexes, table.Schema, name)
	default:
		indexes, err = db.Select[catalogIndex](ctx, mysqlIndexes, name)
	}
	if err != nil {
		return false
	}
	for i := 0; i < len(indexes); {
		index := indexes[i]
		columns := []string{}
		valid := catalogName.MatchString(index.Name)
		for i < len(indexes) && indexes[i].Name == index.Name {
			row := indexes[i]
			if row.Unrepresentable || row.Column == nil || !known[*row.Column] {
				valid = false
			} else {
				columns = append(columns, *row.Column)
			}
			i++
		}
		if !valid {
			section.markPartial("incomplete_metadata")
			continue
		}
		section.Records = append(section.Records, schemaRecord(base, "index", record{
			"name": index.Name, "columns": columns, "unique": index.IsUnique, "primary": index.IsPrimary,
		}))
	}
	keys, err := builder.ForeignKeys(ctx, lookup)
	if err != nil {
		return false
	}
	for _, key := range keys {
		targetSchema := ""
		if dialect == db.Postgres {
			targetSchema = key.ForeignSchema
		}
		if !catalogName.MatchString(key.Name) || !s.approved(targetSchema, key.ForeignTable) ||
			(dialect != db.Postgres && key.ForeignSchema != table.Schema) ||
			len(key.Columns) == 0 || len(key.Columns) != len(key.ForeignColumns) ||
			!slicesAll(key.Columns, func(name string) bool { return known[name] }) ||
			!slicesAll(key.ForeignColumns, catalogName.MatchString) {
			section.markPartial("incomplete_metadata")
			continue
		}
		// The native API returns comma-delimited FK columns. Verify each
		// referenced identifier exists and omit tuples with ambiguous parsing.
		if !s.targetColumns(ctx, dialect, key, targetSchema) {
			section.markPartial("incomplete_metadata")
			continue
		}
		section.Records = append(section.Records, schemaRecord(base, "foreign_key", record{
			"name": key.Name, "columns": key.Columns, "target_schema": nullableString(targetSchema),
			"target_table": key.ForeignTable, "target_columns": key.ForeignColumns,
			"on_update": strings.ToLower(key.OnUpdate), "on_delete": strings.ToLower(key.OnDelete),
		}))
	}
	return true
}

func (s SchemaScope) targetColumns(ctx context.Context, dialect db.Dialect, key db.ForeignKeyInfo, schema string) bool {
	var names []string
	var err error
	if dialect == db.Postgres {
		names, err = db.Select[string](ctx, `select a.attname from pg_attribute a join pg_class t on t.oid = a.attrelid
			join pg_namespace n on n.oid = t.relnamespace where n.nspname = ? and t.relname = ? and a.attnum > 0 and not a.attisdropped`, schema, key.ForeignTable)
	} else {
		names, err = db.Select[string](ctx, "select column_name from information_schema.columns where table_schema = database() and table_name = ?", key.ForeignTable)
	}
	return err == nil && !slices.ContainsFunc(names, func(n string) bool { return strings.Contains(n, ",") }) &&
		slicesAll(key.ForeignColumns, func(n string) bool { return slices.Contains(names, n) })
}

func slicesAll(values []string, f func(string) bool) bool {
	return !slices.ContainsFunc(values, func(value string) bool { return !f(value) })
}
