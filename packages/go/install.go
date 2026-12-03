package auditor

import (
	"bytes"
	"context"
	"errors"
	"io/fs"
	"os"
	"path"
	"strings"

	laravel "go.laravel.com"
	"go.laravel.com/console"
)

type installSkillCommand struct{}

func (*installSkillCommand) Name() string { return "auditor:install" }
func (*installSkillCommand) Description() string {
	return "Install the Go auditing skill and schemas in the current project"
}
func (*installSkillCommand) Arguments() []laravel.Argument {
	return []laravel.Argument{{Name: "agent", Description: "Agent destination: codex, claude_code, copilot", Required: true}}
}

func (*installSkillCommand) Run(ctx context.Context, c *console.Console) error {
	destinations := map[string]string{"codex": ".agents/skills", "claude_code": ".claude/skills", "copilot": ".github/skills"}
	dir, ok := destinations[c.Args[0]]
	if !ok {
		return errors.New("unsupported skill destination")
	}
	dir += "/laravel-auditor-go"
	root, err := os.OpenRoot(".")
	if err != nil {
		return errors.New("cannot open current project")
	}
	defer root.Close()
	if err := installSkill(ctx, root, dir); err != nil {
		return err
	}
	_, err = c.Stdout().Write([]byte(dir + "\n"))
	return err
}

func installSkill(ctx context.Context, root *os.Root, dir string) error {
	sources := []string{"resources/skills/laravel-auditor-go/SKILL.md", "resources/methodology.md",
		"resources/schema/finding.schema.json", "resources/schema/report.schema.json",
		"resources/schema/findings-baseline.schema.json", "resources/schema/go-migration-risk.schema.json",
		"resources/schema/go-change-review.schema.json"}
	base := ""
	for _, part := range strings.Split(dir, "/") {
		base = path.Join(base, part)
		err := root.Mkdir(base, 0o755)
		if err != nil && !errors.Is(err, fs.ErrExist) {
			return errors.New("cannot create skill directory")
		}
		info, err := root.Lstat(base)
		if err != nil || !info.IsDir() {
			return errors.New("skill destination must be a real directory")
		}
	}
	pending := make(map[string][]byte, len(sources))
	for _, source := range sources {
		content, err := resources.ReadFile(source)
		if err != nil {
			return errors.New("embedded agent resource is missing")
		}
		rel := path.Join(dir, path.Base(source))
		info, err := root.Lstat(rel)
		if errors.Is(err, fs.ErrNotExist) {
			pending[rel] = content
			continue
		}
		if err != nil || !info.Mode().IsRegular() || info.Size() != int64(len(content)) {
			return errors.New("skill destination contains a conflicting file")
		}
		current, err := readRegular(root.FS(), rel, int64(len(content)))
		if err != nil || !bytes.Equal(current, content) {
			return errors.New("skill destination contains a conflicting file")
		}
	}
	created := []string{}
	success := false
	defer func() {
		if !success {
			for _, file := range created {
				_ = root.Remove(file)
			}
		}
	}()
	for _, source := range sources {
		rel := path.Join(dir, path.Base(source))
		content, missing := pending[rel]
		if !missing {
			continue
		}
		if err := ctx.Err(); err != nil {
			return err
		}
		if err := writeSkillFile(root, rel, content, &created); err != nil {
			return err
		}
	}
	success = true
	return nil
}

func writeSkillFile(root *os.Root, rel string, content []byte, created *[]string) error {
	file, err := root.OpenFile(rel, os.O_WRONLY|os.O_CREATE|os.O_EXCL, 0o644)
	if err != nil {
		return errors.New("cannot create skill file")
	}
	*created = append(*created, rel)
	_, writeErr := file.Write(content)
	closeErr := file.Close()
	if writeErr != nil || closeErr != nil {
		return errors.New("cannot write skill file")
	}
	return nil
}
