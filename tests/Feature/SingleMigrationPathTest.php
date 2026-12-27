<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use LaravelAuditor\Context\Migrations\MigrationSourceReview;

it('reviews an individually registered application migration without admitting its neighbors', function () {
    $directory = base_path('auditor-single-'.uniqid());
    mkdir($directory);
    $name = '2030_01_01_000001_single_registration.php';
    $file = $directory.DIRECTORY_SEPARATOR.$name;
    $neighbor = $directory.DIRECTORY_SEPARATOR.'2030_01_01_000002_neighbor.php';
    $other = $directory.DIRECTORY_SEPARATOR.'other.txt';
    $external = sys_get_temp_dir().DIRECTORY_SEPARATOR.'auditor-external-'.uniqid().'.php';
    $link = $directory.DIRECTORY_SEPARATOR.'alias.php';
    $marker = $directory.DIRECTORY_SEPARATOR.'executed';
    $relative = basename($directory).'/'.$name;
    $php = '<?php file_put_contents('.var_export($marker, true).', "EXECUTED"); return new class { public function up() { Schema::drop("archived_data"); } };';

    try {
        foreach ([$file, $neighbor, $other, $external] as $path) {
            file_put_contents($path, $php);
        }

        $migrator = app('migrator');
        $migrator->path($file);
        $migrator->path($file);
        expect($migrator->getMigrationFiles($migrator->paths()))->toContain($file);

        if (function_exists('symlink') && @symlink($neighbor, $link)) {
            $migrator->path($link);
        }

        $migrator->path($other);
        $migrator->path($external);
        $migrator->path($directory.DIRECTORY_SEPARATOR.'missing.php');

        expect(Artisan::call('auditor:context', ['collector' => 'migrations']))->toBe(0);
        $output = Artisan::output();
        $context = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
        $paths = array_column($context['migrations'], 'file');

        expect(array_keys($paths, $relative, true))->toHaveCount(1);

        foreach (['neighbor.php', 'alias.php', 'other.txt', 'missing.php', basename($external), basename($directory).'/executed'] as $excluded) {
            expect($output)->not->toContain($excluded);
        }

        $review = app(MigrationSourceReview::class);
        $result = $review->review([$relative, $file]);

        expect($result['files'])->toHaveCount(1)
            ->and($result['files'][0]['file'])->toBe($relative)
            ->and($result['files'][0]['indicators'][0]['code'])->toBe('source_table_drop')
            ->and(json_encode($result, JSON_THROW_ON_ERROR))->not->toContain($marker);

        foreach ([$neighbor, $external] as $rejected) {
            expect(fn () => $review->review([$rejected]))->toThrow(RuntimeException::class, 'registered migration paths');
        }

        expect(is_file($marker))->toBeFalse();
    } finally {
        if (is_link($link)) {
            unlink($link);
        }

        foreach ([$file, $neighbor, $other, $external, $marker] as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        rmdir($directory);
    }
});
