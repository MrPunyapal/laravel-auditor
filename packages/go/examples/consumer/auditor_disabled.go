//go:build !auditor

package main

import laravel "go.laravel.com"

func auditorPackages() []laravel.Package {
	return nil
}
