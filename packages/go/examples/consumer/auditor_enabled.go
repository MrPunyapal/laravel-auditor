//go:build auditor

package main

import (
	"github.com/MrPunyapal/laravel-auditor/packages/go"
	laravel "go.laravel.com"
)

func auditorPackages() []laravel.Package {
	return []laravel.Package{auditor.New()}
}
