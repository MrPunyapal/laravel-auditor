package main

import (
	laravel "go.laravel.com"
)

func main() {
	laravel.Run(laravel.Options{Packages: auditorPackages()})
}
