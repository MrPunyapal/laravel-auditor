package auditor

import (
	"errors"
	"io"
	"io/fs"
)

func readRegular(root fs.FS, name string, limit int64) ([]byte, error) {
	info, err := fs.Stat(root, name)
	if err != nil || !info.Mode().IsRegular() || info.Size() > limit {
		return nil, errors.New("invalid input file")
	}
	f, err := root.Open(name)
	if err != nil {
		return nil, errors.New("cannot open input")
	}
	defer f.Close()
	info, err = f.Stat()
	if err != nil || !info.Mode().IsRegular() {
		return nil, errors.New("expected regular input")
	}
	b, err := io.ReadAll(io.LimitReader(f, limit+1))
	if err != nil || int64(len(b)) > limit {
		return nil, errors.New("cannot read input within limit")
	}
	return b, nil
}

type migrationIndicator struct {
	Operation string `json:"operation"`
	Reference string `json:"reference"`
}
