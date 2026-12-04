<?php

declare(strict_types=1);

it('keeps Docsmith markdown sources with frontmatter', function () {
    $pages = [];

    foreach (['overview', 'php', 'rust', 'go'] as $hub) {
        $source = dirname(__DIR__, 2).'/md/'.$hub;
        $hubPages = glob($source.'/*.md') ?: [];

        expect($hubPages)->not->toBeEmpty()
            ->and(is_file($source.'/index.md'))->toBeTrue();

        $pages = array_merge($pages, $hubPages);
    }

    foreach ($pages as $page) {
        $contents = (string) file_get_contents($page);

        expect($contents)
            ->toStartWith('---')
            ->toContain('title:')
            ->toContain('order:')
            ->toContain('slug: '.basename($page, '.md'));
    }
});

it('has a Docsmith build entry point', function () {
    expect(file_exists(dirname(__DIR__, 2).'/build-docs.php'))->toBeTrue();
    expect((string) file_get_contents(dirname(__DIR__, 2).'/build-docs.php'))->toContain('Docsmith::make()');
});

it('configures per-page Open Graph cards in the hub', function () {
    $build = (string) file_get_contents(dirname(__DIR__, 2).'/build-docs.php');

    expect($build)
        ->toContain('->hub([')
        ->toContain("'overview' =>", "'php' =>", "'rust' =>", "'go' =>")
        ->toContain('ogTemplate')
        ->toContain('favicon(')
        ->toContain('accentColor(')
        ->toContain('captureOg(')
        ->toContain("editPrefix('md')")
        ->toContain("scope: 'all'")
        ->not->toContain("scope: 'per-page'");
});

it('keeps an Open Graph card template with docsmith tokens', function () {
    $template = (string) file_get_contents(dirname(__DIR__, 2).'/resources/docs/og-card.html');

    expect($template)
        ->toContain('{title}')
        ->toContain('{description}')
        ->toContain('{accent_color}');
});

it('keeps a favicon for the docs site', function () {
    expect(file_exists(dirname(__DIR__, 2).'/resources/docs/favicon.svg'))->toBeTrue();
});
