use std::collections::{BTreeMap, BTreeSet};

use laravel::Application;
use laravel::db::{Connection, DatabaseManager, Driver, Migrations, Row};
use serde_json::{Value, json};
use sha2::{Digest, Sha256};

use super::{failed, observed, safe_identifier};

pub(super) async fn capture(app: &Application, alias: &str) -> (Value, Value) {
    let manager = app.resolve::<DatabaseManager>().await;
    let connection = manager.connection(alias);
    let Ok(connection) = connection else {
        return (
            failed(&format!("schema.connection.{alias}")),
            failed(&format!("migrations.ledger.{alias}")),
        );
    };
    let driver = driver_name(connection.driver());
    let scope = format!("schema.{driver}.{alias}.base-tables");
    let schema = match collect(&connection, alias, driver).await {
        Ok(catalog) => observed(&scope, catalog.reason, catalog.records),
        Err(_) => failed(&scope),
    };
    (schema, applied(&connection, alias).await)
}

pub(super) async fn registered(app: &Application) -> Vec<String> {
    // The facade still exposes Migrations, but no longer re-exports by_name.
    use laravel_database::db::migrations::MigrationsInternals;

    app.resolve::<Migrations>()
        .await
        .by_name()
        .into_keys()
        .map(str::to_owned)
        .collect()
}

async fn applied(connection: &Connection, alias: &str) -> Value {
    let scope = format!("migrations.ledger.{alias}");
    let driver = connection.driver();
    let existence = match driver {
        Driver::Sqlite => Some(
            "SELECT count(*) FROM main.sqlite_schema WHERE name = 'migrations' COLLATE NOCASE AND type IN ('table', 'view')",
        ),
        // pg_class is independent of information_schema privilege filtering.
        // An out-of-path relation makes absence inconclusive if lookup fails.
        Driver::Postgres => {
            Some("SELECT count(*) FROM pg_catalog.pg_class WHERE relname = 'migrations'")
        }
        Driver::MySql | Driver::MariaDb => None,
    };
    if let Some(sql) = existence {
        match connection.query(sql).scalar::<i64>().await {
            Ok(Some(0)) => return observed(&scope, None, Vec::new()),
            Ok(Some(_)) => {}
            _ => return failed(&scope),
        }
    }
    let sql = if driver == Driver::Sqlite {
        "SELECT migration FROM main.migrations ORDER BY migration"
    } else {
        "SELECT migration FROM migrations ORDER BY migration"
    };
    let rows = match connection.query(sql).select().await {
        Ok(rows) => rows,
        #[cfg(feature = "database-mysql")]
        Err(error)
            if matches!(driver, Driver::MySql | Driver::MariaDb) && mysql_missing_table(&error) =>
        {
            return observed(&scope, None, Vec::new());
        }
        Err(_) => return failed(&scope),
    };
    let mut reason = None;
    let mut seen = BTreeSet::new();
    let mut duplicates = BTreeSet::new();
    for row in rows {
        let Ok(name) = row.try_get::<String>("migration") else {
            return failed(&scope);
        };
        if !safe_identifier(&name) {
            reason = Some("redacted");
        } else if !seen.insert(name.clone()) {
            duplicates.insert(name);
        }
    }
    if !duplicates.is_empty() {
        reason = Some("ambiguous_identity");
    }
    observed(
        &scope,
        reason,
        seen.difference(&duplicates)
            .map(|name| json!({"kind": "applied", "reference": name}))
            .collect(),
    )
}

#[cfg(feature = "database-mysql")]
fn mysql_missing_table(error: &laravel::Error) -> bool {
    use laravel::db::DatabaseError;

    error
        .downcast_ref::<DatabaseError>()
        .and_then(DatabaseError::as_server_error)
        .is_some_and(|error| error.mysql_errno == Some(1146))
}

fn driver_name(driver: Driver) -> &'static str {
    match driver {
        Driver::Sqlite => "sqlite",
        Driver::Postgres => "pgsql",
        Driver::MySql => "mysql",
        Driver::MariaDb => "mariadb",
    }
}

#[derive(Default)]
struct Catalog {
    reason: Option<&'static str>,
    records: Vec<Value>,
}

impl Catalog {
    fn safe(&mut self, name: &str) -> bool {
        if safe_identifier(name) {
            return true;
        }
        self.redacted();
        false
    }

    fn redacted(&mut self) {
        if self.reason != Some("ambiguous_identity") {
            self.reason = Some("redacted");
        }
    }

    fn incomplete(&mut self) {
        if self.reason.is_none() {
            self.reason = Some("incomplete_metadata");
        }
    }
}

struct Table<'a> {
    alias: &'a str,
    driver: &'a str,
    schema: &'a str,
    name: &'a str,
}

impl Table<'_> {
    fn record(&self, kind: &str, fields: Value) -> Value {
        let mut record = json!({"kind": kind, "connection": self.alias, "driver": self.driver,
            "schema": (self.driver == "pgsql").then_some(self.schema), "table": self.name});
        if let (Some(record), Value::Object(fields)) = (record.as_object_mut(), fields) {
            record.extend(fields);
        }
        record
    }
}

async fn collect(connection: &Connection, alias: &str, driver: &str) -> laravel::Result<Catalog> {
    let mut catalog = Catalog::default();
    if matches!(connection.driver(), Driver::MySql | Driver::MariaDb) {
        // INFORMATION_SCHEMA exposes an account-dependent subset. A successful
        // query cannot establish whether another table or column was hidden.
        catalog.incomplete();
    }
    for table in connection.schema().tables().await? {
        if !catalog.safe(&table.name) || (driver == "pgsql" && !catalog.safe(&table.schema)) {
            continue;
        }
        let table = Table {
            alias,
            driver,
            schema: &table.schema,
            name: &table.name,
        };
        catalog.records.push(table.record("table", json!({})));
        let sql = match connection.driver() {
            Driver::Sqlite => r#"select name, type as native_type,
                ("notnull" = 0 and not (pk > 0 and (
                    exists (select 1 from pragma_table_list(?1) where schema = ?2 and (wr <> 0 or strict <> 0))
                    or (lower(type) = 'integer' and not exists
                        (select 1 from pragma_index_list(?1, ?2) where origin = 'pk'))))) as nullable,
                (hidden in (2, 3)) as generated, (hidden = 1) as hidden
                from pragma_table_xinfo(?1, ?2) order by cid"#,
            Driver::Postgres => "select a.attname as name, pg_catalog.format_type(a.atttypid, a.atttypmod) as native_type,
                (not a.attnotnull)::int as nullable, (a.attgenerated <> '')::int as generated, 0 as hidden
                from pg_catalog.pg_attribute a join pg_catalog.pg_class c on c.oid = a.attrelid
                join pg_catalog.pg_namespace n on n.oid = c.relnamespace
                where c.relname = $1 and n.nspname = $2 and a.attnum > 0 and not a.attisdropped order by a.attnum",
            Driver::MySql | Driver::MariaDb => "select column_name as name, column_type as native_type,
                (is_nullable = 'YES') as nullable, (coalesce(generation_expression, '') <> '') as `generated`,
                (extra like '%INVISIBLE%') as `hidden` from information_schema.columns
                where table_name = ? and table_schema = ? order by ordinal_position",
        };
        for row in table_query(connection, &table, sql).await? {
            let name = row.try_get::<String>("name")?;
            let data_type = row.try_get::<String>("native_type")?;
            if data_type.is_empty() {
                catalog.incomplete();
                continue;
            }
            if !catalog.safe(&name) || !safe_type(&data_type) {
                catalog.redacted();
                continue;
            }
            catalog.records.push(table.record(
                "column",
                json!({
                "name": name, "native_type": data_type, "nullable": flag(&row, "nullable")?,
                    "generated": flag(&row, "generated")?, "hidden": flag(&row, "hidden")?,
                }),
            ));
        }
        indexes(connection, &table, &mut catalog).await?;
        foreign_keys(connection, &table, &mut catalog).await?;
    }
    Ok(catalog)
}

async fn table_query(
    connection: &Connection,
    table: &Table<'_>,
    sql: &'static str,
) -> laravel::Result<Vec<Row>> {
    connection
        .query(sql)
        .bind(table.name.to_owned())
        .bind(table.schema.to_owned())
        .select()
        .await
}

fn safe_type(value: &str) -> bool {
    if value.len() > 128 {
        return false;
    }
    let mut modifiers = false;
    for byte in value.bytes() {
        match byte {
            b'(' if !modifiers => modifiers = true,
            b')' if modifiers => modifiers = false,
            byte if modifiers && (byte.is_ascii_digit() || matches!(byte, b' ' | b',' | b'-')) => {}
            byte if !modifiers && (byte.is_ascii_alphanumeric() || b"_ [].".contains(&byte)) => {}
            _ => return false,
        }
    }
    !modifiers
}

fn flag(row: &Row, key: &str) -> laravel::Result<bool> {
    row.try_get::<i64>(key).map(|value| value != 0)
}

async fn indexes(
    connection: &Connection,
    table: &Table<'_>,
    catalog: &mut Catalog,
) -> laravel::Result<()> {
    let sql = match connection.driver() {
        Driver::Sqlite => r#"select l.name, i.name as column_name, l."unique" as is_unique, (l.origin = 'pk') as is_primary,
            (l.partial <> 0 or i.cid < 0 or i.desc <> 0 or i.coll collate nocase <> 'BINARY') as omitted, i.seqno as position, 0 as synthetic
            from pragma_index_list(?1, ?2) l join pragma_index_xinfo(l.name, ?2) i where i.key = 1
            union all select 'primary', name, 1, 1, 0, pk, 1 from pragma_table_xinfo(?1, ?2) where pk > 0 and not exists
                (select 1 from pragma_index_list(?1, ?2) where origin = 'pk') order by 1, 7, 6"#,
        Driver::Postgres => "select ix.relname as name, a.attname as column_name, i.indisunique::int as is_unique,
            i.indisprimary::int as is_primary, (i.indpred is not null or i.indexprs is not null or
            i.indnatts <> i.indnkeyatts or not i.indisvalid or not i.indisready)::int as omitted
            from pg_catalog.pg_index i join pg_catalog.pg_class c on c.oid = i.indrelid
            join pg_catalog.pg_namespace n on n.oid = c.relnamespace join pg_catalog.pg_class ix on ix.oid = i.indexrelid
            join lateral unnest(i.indkey::int2[]) with ordinality as keys(num, pos) on true
            left join pg_catalog.pg_attribute a on a.attrelid = c.oid and a.attnum = keys.num
            where c.relname = $1 and n.nspname = $2 order by ix.relname, keys.pos",
        Driver::MySql | Driver::MariaDb => "select index_name as name, column_name as column_name, (non_unique = 0) as is_unique,
            (index_name = 'PRIMARY') as is_primary, (sub_part is not null or column_name is null or coalesce(collation = 'D', 0)) as omitted
            from information_schema.statistics where table_name = ? and table_schema = ? order by index_name, seq_in_index",
    };
    #[derive(Default)]
    struct Index {
        columns: Vec<String>,
        unique: bool,
        primary: bool,
        omitted: bool,
    }
    let mut indexes = BTreeMap::<(String, bool), Index>::new();
    for row in table_query(connection, table, sql).await? {
        let synthetic = table.driver == "sqlite" && flag(&row, "synthetic")?;
        let index = indexes
            .entry((row.try_get("name")?, synthetic))
            .or_default();
        index.unique = flag(&row, "is_unique")?;
        index.primary = flag(&row, "is_primary")?;
        index.omitted |= flag(&row, "omitted")?;
        if let Some(column) = row.try_get::<Option<String>>("column_name")? {
            index.omitted |= !catalog.safe(&column);
            index.columns.push(column);
        } else {
            index.omitted = true;
        }
    }
    let primary = "primary".to_owned();
    if indexes.contains_key(&(primary.clone(), true))
        && indexes.contains_key(&(primary.clone(), false))
    {
        indexes.remove(&(primary.clone(), true));
        indexes.remove(&(primary, false));
        catalog.reason = Some("ambiguous_identity");
    }
    for ((name, _), index) in indexes {
        if !catalog.safe(&name) || index.omitted || index.columns.is_empty() {
            catalog.incomplete();
        } else {
            catalog.records.push(table.record(
                "index",
                json!({"name": name, "columns": index.columns,
                "unique": index.unique, "primary": index.primary}),
            ));
        }
    }
    Ok(())
}

async fn foreign_keys(
    connection: &Connection,
    table: &Table<'_>,
    catalog: &mut Catalog,
) -> laravel::Result<()> {
    let sql = match connection.driver() {
        Driver::Sqlite => r#"select cast(id as text) as name, "from" as column_name, "to" as target_column,
            ?2 as target_schema, "table" as target_table, on_update, on_delete from pragma_foreign_key_list(?1, ?2) order by id, seq"#,
        Driver::Postgres => "select fk.conname as name, a.attname as column_name, ta.attname as target_column,
            tn.nspname as target_schema, tc.relname as target_table, fk.confupdtype::text as on_update, fk.confdeltype::text as on_delete
            from pg_catalog.pg_constraint fk join pg_catalog.pg_class c on c.oid = fk.conrelid
            join pg_catalog.pg_namespace n on n.oid = c.relnamespace join pg_catalog.pg_class tc on tc.oid = fk.confrelid
            join pg_catalog.pg_namespace tn on tn.oid = tc.relnamespace
            join lateral unnest(fk.conkey) with ordinality as keys(num, pos) on true
            join pg_catalog.pg_attribute a on a.attrelid = c.oid and a.attnum = keys.num
            join pg_catalog.pg_attribute ta on ta.attrelid = tc.oid and ta.attnum = fk.confkey[keys.pos]
            where fk.contype = 'f' and c.relname = $1 and n.nspname = $2 order by fk.conname, keys.pos",
        Driver::MySql | Driver::MariaDb => "select k.constraint_name as name, k.column_name as column_name, k.referenced_column_name as target_column,
            k.referenced_table_schema as target_schema, k.referenced_table_name as target_table, r.update_rule as on_update, r.delete_rule as on_delete
            from information_schema.key_column_usage k left join information_schema.referential_constraints r
            on r.constraint_schema = k.constraint_schema and r.constraint_name = k.constraint_name and r.table_name = k.table_name
            where k.table_name = ? and k.table_schema = ? and k.referenced_table_name is not null order by k.constraint_name, k.ordinal_position",
    };
    struct Key {
        schema: String,
        table: String,
        columns: Vec<String>,
        target_columns: Vec<String>,
        update: Option<&'static str>,
        delete: Option<&'static str>,
        omitted: bool,
    }
    let mut keys = BTreeMap::<String, Key>::new();
    for row in table_query(connection, table, sql).await? {
        let name: String = row.try_get("name")?;
        let schema: Option<String> = row.try_get("target_schema")?;
        let Some(schema) = schema else {
            catalog.incomplete();
            continue;
        };
        let target: String = row.try_get("target_table")?;
        let update = row.try_get::<Option<String>>("on_update")?;
        let delete = row.try_get::<Option<String>>("on_delete")?;
        let update = update.as_deref().and_then(action);
        let delete = delete.as_deref().and_then(action);
        let key = keys.entry(name).or_insert(Key {
            schema,
            table: target,
            columns: Vec::new(),
            target_columns: Vec::new(),
            update,
            delete,
            omitted: false,
        });
        let column: String = row.try_get("column_name")?;
        let referenced = row.try_get::<Option<String>>("target_column")?;
        key.omitted |= !catalog.safe(&column);
        key.columns.push(column);
        if let Some(target_column) = referenced {
            key.omitted |= !catalog.safe(&target_column);
            key.target_columns.push(target_column);
        } else {
            key.omitted = true;
        }
    }
    let mut projected = BTreeMap::new();
    let mut duplicates = BTreeSet::new();
    for (mut name, key) in keys {
        let pg = table.driver == "pgsql";
        if key.omitted
            || (!pg && key.schema != table.schema)
            || !catalog.safe(&name)
            || !catalog.safe(&key.table)
            || (pg && !catalog.safe(&key.schema))
        {
            catalog.incomplete();
            continue;
        }
        if table.driver == "sqlite" {
            let identity = json!([key.columns, key.table, key.target_columns]);
            name = format!("sqlite-fk-{:x}", Sha256::digest(identity.to_string()));
        }
        if key.update.is_none() || key.delete.is_none() {
            catalog.incomplete();
        }
        if projected.insert(name.clone(), table.record("foreign_key", json!({"name": name, "columns": key.columns,
            "target_schema": pg.then_some(key.schema), "target_table": key.table, "target_columns": key.target_columns,
            "on_update": key.update, "on_delete": key.delete}))).is_some() {
            duplicates.insert(name);
        }
    }
    for duplicate in duplicates {
        projected.remove(&duplicate);
        catalog.reason = Some("ambiguous_identity");
    }
    catalog.records.extend(projected.into_values());
    Ok(())
}

fn action(value: &str) -> Option<&'static str> {
    match value.to_ascii_lowercase().as_str() {
        "a" | "no action" => Some("no action"),
        "r" | "restrict" => Some("restrict"),
        "c" | "cascade" => Some("cascade"),
        "n" | "set null" => Some("set null"),
        "d" | "set default" => Some("set default"),
        _ => None,
    }
}
