package auditor

import (
	"context"
	"go/ast"
	"go/parser"
	"go/token"
	"io/fs"
	"os"
	"regexp"
	"slices"
	"strconv"
	"strings"

	"go.laravel.com/db"
)

// SourceScope approves repository-relative Go files for syntax inspection.
// Scope identifies the file selection and disclosure boundary.
type SourceScope struct {
	Root  string
	Scope string
	Files []string
}

// MigrationScope inspects the default connection's Laravel migration ledger.
// Registered is the registration list supplied by the host, if available.
type MigrationScope struct {
	Scope      string
	Connection string
	Registered []db.Migration
	AllowName  func(string) bool
}

var sourcePath = regexp.MustCompile(`^[A-Za-z0-9_./-]{1,240}\.go$`)

func (s SourceScope) collect(ctx context.Context) (evidenceSection, evidenceSection) {
	authScope, migrationScope := "go-source:"+s.Scope, "go-source:"+s.Scope
	if !safeLabel(s.Scope) {
		authScope, migrationScope = "go-source", "go-source"
	}
	auth, migrations := observed(authScope), observed(migrationScope)
	_, ok := s.scan(ctx, &auth, &migrations)
	if !ok {
		return unavailable(authScope, "failed", "collection_failed"), unavailable(migrationScope, "failed", "collection_failed")
	}
	return auth, migrations
}

func (s SourceScope) scan(ctx context.Context, auth, migrations *evidenceSection) ([]migrationIndicator, bool) {
	if !safeLabel(s.Scope) || s.Root == "" || len(s.Files) > 2000 {
		return nil, false
	}
	root, err := os.OpenRoot(s.Root)
	if err != nil {
		return nil, false
	}
	defer root.Close()
	files := slices.Clone(s.Files)
	slices.Sort(files)
	var indicators []migrationIndicator
	const maxSourceBytes = 32 << 20
	total := 0
	for _, name := range slices.Compact(files) {
		if ctx.Err() != nil || !fs.ValidPath(name) || !sourcePath.MatchString(name) {
			return nil, false
		}
		raw, err := readRegular(root.FS(), name, 1<<20)
		if err != nil {
			return nil, false
		}
		total += len(raw)
		if total > maxSourceBytes {
			return nil, false
		}
		fset := token.NewFileSet()
		f, err := parser.ParseFile(fset, name, raw, 0)
		if err != nil {
			return nil, false
		}
		indicators = append(indicators, inspectSource(fset, f, name, auth, migrations)...)
	}
	// This is a scan of selected syntax across build variants, without Go type
	// checking, indirect calls, package registration or runtime decisions.
	auth.markPartial("incomplete_metadata")
	migrations.markPartial("incomplete_metadata")
	return indicators, true
}

func inspectSource(fset *token.FileSet, f *ast.File, name string, auth, migrations *evidenceSection) []migrationIndicator {
	imports := map[string]string{}
	for _, spec := range f.Imports {
		path, _ := strconv.Unquote(spec.Path.Value)
		switch path {
		case "go.laravel.com/auth", "go.laravel.com/db", "go.laravel.com/schema", "go.laravel.com/web":
			alias := path[strings.LastIndex(path, "/")+1:]
			if spec.Name != nil {
				alias = spec.Name.Name
			}
			if alias != "_" && alias != "." {
				imports[alias] = path
			}
		}
	}
	reference := func(pos token.Pos) string {
		p := fset.PositionFor(pos, false)
		return name + ":" + strconv.Itoa(p.Line) + ":" + strconv.Itoa(p.Column)
	}
	var indicators []migrationIndicator
	inspectRun := func(node ast.Node) {
		ast.Inspect(node, func(n ast.Node) bool {
			call, ok := n.(*ast.CallExpr)
			if !ok {
				return true
			}
			method := migrationSchemaMethod(call.Fun, imports)
			if slices.Contains([]string{"Drop", "DropIfExists", "Rename", "DropAllTables", "Alter"}, method) {
				indicators = append(indicators, migrationIndicator{Operation: method, Reference: reference(call.Pos())})
				if method == "Alter" && len(call.Args) == 3 {
					indicators = append(indicators, inspectBlueprint(call.Args[2], imports, reference)...)
				}
			}
			return true
		})
	}
	inspectMigration := func(elements []ast.Expr, pos token.Pos) {
		migrations.Records = append(migrations.Records, record{"kind": "source_declaration", "reference": reference(pos)})
		for _, element := range elements {
			field, ok := element.(*ast.KeyValueExpr)
			if !ok {
				continue
			}
			key, ok := field.Key.(*ast.Ident)
			if !ok {
				continue
			}
			switch key.Name {
			case "Run":
				switch run := field.Value.(type) {
				case *ast.FuncLit:
					inspectRun(run.Body)
				case *ast.Ident:
					if run.Obj != nil {
						if declaration, ok := run.Obj.Decl.(*ast.FuncDecl); ok && declaration.Body != nil {
							inspectRun(declaration.Body)
						}
					}
				}
			case "NoTransaction":
				if literal, ok := field.Value.(*ast.Ident); ok && literal.Name == "true" && literal.Obj == nil {
					indicators = append(indicators, migrationIndicator{Operation: "NoTransaction", Reference: reference(field.Pos())})
				}
			}
		}
	}
	ast.Inspect(f, func(node ast.Node) bool {
		switch n := node.(type) {
		case *ast.CallExpr:
			if isAuthorizationCall(n, imports) {
				auth.Records = append(auth.Records, record{"kind": "call_site", "reference": reference(n.Pos())})
			}
		case *ast.FuncDecl:
			if isRequestAuthorization(n, imports) {
				auth.Records = append(auth.Records, record{"kind": "policy_declaration", "reference": reference(n.Pos())})
			}
			if n.Type.Results != nil {
				for _, result := range n.Type.Results.List {
					pkg, selector := importedSelector(result.Type, imports)
					if pkg == "go.laravel.com/auth" && (selector == "Ability" || selector == "GuestAbility") {
						auth.Records = append(auth.Records, record{"kind": "ability_declaration", "reference": reference(n.Pos())})
						break
					}
				}
			}
		case *ast.CompositeLit:
			pkg, selector := importedSelector(n.Type, imports)
			if pkg == "go.laravel.com/db" && selector == "Migration" {
				inspectMigration(n.Elts, n.Pos())
			}
			if typ, ok := n.Type.(*ast.ArrayType); ok {
				pkg, selector := importedSelector(typ.Elt, imports)
				if pkg == "go.laravel.com/db" && selector == "Migration" {
					for _, entry := range n.Elts {
						if literal, ok := entry.(*ast.CompositeLit); ok && literal.Type == nil {
							inspectMigration(literal.Elts, literal.Pos())
						}
					}
				}
			}
		}
		return true
	})
	return indicators
}

func isAuthorizationCall(call *ast.CallExpr, imports map[string]string) bool {
	pkg, name := importedSelector(call.Fun, imports)
	if pkg == "go.laravel.com/auth" {
		return slices.Contains([]string{"Can", "Allows", "Authorize", "AuthorizeFor", "Authenticated"}, name)
	}

	// Allowed is also a common application method. Require an explicit Laravel
	// ability type on the receiver's declaration in this file.
	sel, ok := ast.Unparen(call.Fun).(*ast.SelectorExpr)
	if !ok || sel.Sel.Name != "Allowed" || len(call.Args) != 1 {
		return false
	}
	id, ok := ast.Unparen(sel.X).(*ast.Ident)
	if !ok || id.Obj == nil || id.Obj.Kind != ast.Var {
		return false
	}
	var typ ast.Expr
	switch decl := id.Obj.Decl.(type) {
	case *ast.Field:
		typ = decl.Type
	case *ast.ValueSpec:
		typ = decl.Type
	default:
		return false
	}
	ability, ok := ast.Unparen(typ).(*ast.IndexExpr)
	if !ok {
		return false
	}
	pkg, name = importedSelector(ability.X, imports)
	return pkg == "go.laravel.com/auth" && (name == "Ability" || name == "GuestAbility")
}

func isRequestAuthorization(decl *ast.FuncDecl, imports map[string]string) bool {
	if decl.Recv == nil || decl.Name.Name != "Authorize" || decl.Type.Params.NumFields() != 1 || decl.Type.Results.NumFields() != 1 {
		return false
	}
	request, ok := decl.Type.Params.List[0].Type.(*ast.StarExpr)
	if !ok {
		return false
	}
	pkg, name := importedSelector(request.X, imports)
	result, ok := decl.Type.Results.List[0].Type.(*ast.Ident)
	return pkg == "go.laravel.com/web" && name == "Request" && ok && result.Name == "error" && result.Obj == nil
}

func inspectBlueprint(expr ast.Expr, imports map[string]string, reference func(token.Pos) string) []migrationIndicator {
	fn, ok := expr.(*ast.FuncLit)
	if !ok || fn.Type.Params.NumFields() != 1 || len(fn.Type.Params.List[0].Names) != 1 {
		return nil
	}
	param := fn.Type.Params.List[0]
	blu, ok := param.Type.(*ast.StarExpr)
	if !ok {
		return nil
	}
	pkg, name := importedSelector(blu.X, imports)
	if (pkg != "go.laravel.com/schema" && pkg != "go.laravel.com/db") || name != "Blueprint" {
		return nil
	}
	var indicators []migrationIndicator
	ast.Inspect(fn.Body, func(node ast.Node) bool {
		call, ok := node.(*ast.CallExpr)
		if !ok {
			return true
		}
		sel, ok := call.Fun.(*ast.SelectorExpr)
		if !ok {
			return true
		}
		receiver, ok := sel.X.(*ast.Ident)
		if ok && receiver.Obj == param.Names[0].Obj && slices.Contains([]string{"DropColumn", "RenameColumn", "DropIndex", "DropForeign"}, sel.Sel.Name) {
			indicators = append(indicators, migrationIndicator{Operation: sel.Sel.Name, Reference: reference(call.Pos())})
		}
		return true
	})
	return indicators
}

func migrationSchemaMethod(fun ast.Expr, imports map[string]string) string {
	if pkg, method := importedSelector(fun, imports); pkg == "go.laravel.com/schema" {
		return method
	}
	// Laravel's schema helpers delegate to db.From(ctx).Schema(). Match the
	// whole chain so unrelated builders with the same method names stay out.
	sel, ok := fun.(*ast.SelectorExpr)
	if !ok {
		return ""
	}
	builder, ok := sel.X.(*ast.CallExpr)
	if !ok || len(builder.Args) != 0 {
		return ""
	}
	schema, ok := builder.Fun.(*ast.SelectorExpr)
	if !ok || schema.Sel.Name != "Schema" {
		return ""
	}
	from, ok := schema.X.(*ast.CallExpr)
	if !ok || len(from.Args) != 1 {
		return ""
	}
	pkg, name := importedSelector(from.Fun, imports)
	if pkg != "go.laravel.com/db" || name != "From" {
		return ""
	}
	return sel.Sel.Name
}

func importedSelector(expr ast.Expr, imports map[string]string) (string, string) {
	switch n := expr.(type) {
	case *ast.IndexExpr:
		expr = n.X
	case *ast.IndexListExpr:
		expr = n.X
	}
	sel, ok := expr.(*ast.SelectorExpr)
	if !ok {
		return "", ""
	}
	alias, ok := sel.X.(*ast.Ident)
	if !ok || alias.Obj != nil {
		return "", ""
	}
	return imports[alias.Name], sel.Sel.Name
}

func (m MigrationScope) collect(ctx context.Context, source evidenceSection) evidenceSection {
	if !safeLabel(m.Scope) || m.AllowName == nil {
		return unavailable("go-migration-ledger", "failed", "collection_failed")
	}
	scope := "go-migration-ledger:" + m.Scope
	if source.Status != "not_requested" {
		scope += ":" + source.Scope
	}
	runtime := observed(scope)
	runtime.Records = append(runtime.Records, source.Records...)
	if source.Status != "not_requested" && source.Status != "observed" || m.Registered == nil {
		runtime.markPartial("incomplete_metadata")
	}
	approved := func(name string) bool {
		return len(name) <= 160 && namePattern.MatchString(name) && m.AllowName(name)
	}
	registered := map[string]int{}
	for _, migration := range m.Registered {
		registered[migration.Name]++
	}
	for _, migration := range m.Registered {
		switch {
		case registered[migration.Name] > 1:
			runtime.markPartial("ambiguous_identity")
		case !approved(migration.Name):
			runtime.markPartial("redacted")
		case migration.Run == nil:
			runtime.markPartial("incomplete_metadata")
		default:
			runtime.Records = append(runtime.Records, record{"kind": "registered", "reference": migration.Name})
		}
	}
	conn := auditConnection(ctx, m.Connection)
	if conn == nil || conn.Pool() == nil {
		return migrationLedgerFailed(runtime)
	}
	conn = conn.Writer()
	ctx, cancel := context.WithTimeout(conn.Context(ctx), evidenceTimeout)
	defer cancel()
	exists, err := conn.Schema().HasTable(ctx, "migrations")
	if err != nil {
		return migrationLedgerFailed(runtime)
	}
	if !exists {
		return runtime
	}
	// Unlike Migrator.Status, preserve duplicate ledger rows long enough to
	// detect ambiguity. Select only the structural ledger fields.
	type ledgerRow struct {
		Migration *string
		Batch     *string
	}
	query := "select migration, cast(batch as char) as batch from migrations"
	switch conn.Dialect() {
	case db.SQLite:
		query = "select migration, case when typeof(batch) = 'integer' then cast(batch as text) end as batch from main.migrations"
	case db.Postgres:
		// HasTable checks the current schema. Read the same table even when
		// a temporary table of the same name shadows it on the search path.
		schemas, err := db.Select[string](ctx, "select current_schema()")
		if err != nil || len(schemas) != 1 || schemas[0] == "" {
			return migrationLedgerFailed(runtime)
		}
		quoted := `"` + strings.ReplaceAll(schemas[0], `"`, `""`) + `"`
		query = "select migration, cast(batch as text) as batch from " + quoted + ".migrations"
	}
	rows, err := db.Select[ledgerRow](ctx, query)
	if err != nil {
		return migrationLedgerFailed(runtime)
	}
	counts := map[string]int{}
	for _, row := range rows {
		if row.Migration != nil {
			counts[*row.Migration]++
		}
	}
	for _, row := range rows {
		switch {
		case row.Migration == nil:
			runtime.markPartial("incomplete_metadata")
		case counts[*row.Migration] > 1:
			runtime.markPartial("ambiguous_identity")
		case !approved(*row.Migration):
			runtime.markPartial("redacted")
		case !validMigrationBatch(row.Batch):
			runtime.markPartial("incomplete_metadata")
		default:
			runtime.Records = append(runtime.Records, record{"kind": "applied", "reference": *row.Migration})
		}
	}
	return runtime
}

func validMigrationBatch(batch *string) bool {
	if batch == nil {
		return false
	}
	n, err := strconv.ParseInt(*batch, 10, 64)
	return err == nil && n > 0
}

func migrationLedgerFailed(runtime evidenceSection) evidenceSection {
	if len(runtime.Records) > 0 {
		runtime.markPartial("incomplete_metadata")
		return runtime
	}
	return unavailable(runtime.Scope, "failed", "collection_failed")
}
