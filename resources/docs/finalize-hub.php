<?php

declare(strict_types=1);

/**
 * Adapt Docsmith 0.5.1 hub metadata and compatibility routes for a project site.
 * Docsmith owns rendering, navigation, search and the switcher.
 */
function finalizeDocumentationHub(string $output, string $source, string $siteUrl, string $baseUrl, string $editBranch): void
{
    $hubs = ['overview', 'php', 'rust', 'go'];
    $site = rtrim($siteUrl, '/');
    $base = rtrim('/'.trim($baseUrl, '/'), '/');
    $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    $read = static function (string $path): string {
        $content = file_get_contents($path);

        if ($content === false) {
            throw new RuntimeException("Missing generated file: {$path}");
        }

        return $content;
    };
    $write = static function (string $path, string $content): void {
        if (! is_dir(dirname($path)) && ! mkdir(dirname($path), 0777, true)) {
            throw new RuntimeException("Cannot create directory for {$path}");
        }

        if (file_put_contents($path, $content) === false) {
            throw new RuntimeException("Cannot write {$path}");
        }
    };

    // Complete inventory from the previous published sitemap and Git tree.
    $legacy = [
        'agents' => 'php/agents',
        'change-review' => 'php/change-review',
        'contributing' => 'overview/contributing',
        'dsa' => 'php/dsa',
        'findings' => 'php/findings',
        'future' => 'overview/future',
        'github-annotations' => 'php/github-annotations',
        'installation' => 'php/installation',
        'mcp' => 'php/mcp',
        'migration-risk' => 'php/migration-risk',
        'multi-language' => 'overview/architecture',
        'prompts' => 'php/prompts',
        'releasing' => 'overview/releasing',
        'roadmap' => 'overview/roadmap',
        'rules' => 'php/rules',
        'security-monitoring' => 'php/security-monitoring',
        'snapshots' => 'php/snapshots',
        'usage' => 'php/usage',
    ];

    // Relative targets also work when deployed under a project subpath.
    $redirect = static function (string $path, string $destination, string $relative) use ($site, $escape, $write): void {
        $target = $escape($relative);
        $canonical = $escape($site.'/'.$destination.'/');
        $js = json_encode($relative, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $write($path, <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Documentation moved | Laravel Auditor</title>
<meta name="robots" content="noindex, follow">
<link rel="canonical" href="{$canonical}">
<script>location.replace({$js} + location.search + location.hash);</script>
<meta http-equiv="refresh" content="0; url={$target}">
</head>
<body><p>Documentation moved. <a href="{$target}">Continue</a>.</p></body>
</html>

HTML);
    };

    $allUrls = [];
    $allSearch = [];
    $allLlms = [];
    $allFull = [];
    $allMarkdown = [];
    $sitemap = static function (array $urls) use ($escape): string {
        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $url) {
            $xml .= '  <url><loc>'.$escape($url)."</loc></url>\n";
        }

        return $xml."</urlset>\n";
    };

    foreach ($hubs as $hub) {
        $dir = $output.'/'.$hub;
        $urls = [];
        $pages = glob($source.'/'.$hub.'/*.md') ?: [];
        sort($pages);

        foreach ($pages as $page) {
            $name = basename($page, '.md');
            $slug = $name === 'index' ? '' : $name.'/';
            $path = $dir.'/'.$slug.'index.html';
            $url = $site.'/'.$hub.'/'.$slug;
            $urls[] = $url;
            $html = $read($path);
            $oldEdit = 'https://github.com/mrpunyapal/laravel-auditor/edit/'.rawurlencode($editBranch).'/md/'.$name.'.md';
            $newEdit = 'https://github.com/mrpunyapal/laravel-auditor/edit/'.rawurlencode($editBranch).'/md/'.$hub.'/'.$name.'.md';
            $html = str_replace($escape($oldEdit), $escape($newEdit), $html);
            foreach ($hubs as $entry) {
                $html = str_replace('value="/'.$entry.'/"', 'value="'.$escape($base.'/'.$entry.'/').'"', $html);
            }

            // Cross-hub Markdown links are valid source links on GitHub.
            // Docsmith 0.5.1 only rewrites Markdown within a single hub.
            $prefix = $slug === '' ? '../' : '../../';
            $html = (string) preg_replace_callback(
                '~href="\.\./(overview|php|rust|go)/([a-z-]+)\.md([?#][^"]*)?"~',
                static function (array $match) use ($prefix, $source): string {
                    if (! is_file($source.'/'.$match[1].'/'.$match[2].'.md')) {
                        throw new RuntimeException('Unknown cross-hub page: '.$match[0]);
                    }
                    $target = $match[2] === 'index' ? '' : $match[2].'/';

                    return 'href="'.$prefix.$match[1].'/'.$target.($match[3] ?? '').'"';
                },
                $html,
            );

            // Per-hub output paths are correct, but 0.5.1 metadata uses the
            // global site URL and entry-relative paths.
            $html = (string) preg_replace('~<meta property="og:url" content="[^"]*">~', '<meta property="og:url" content="'.$escape($url).'">', $html);
            $html = (string) preg_replace('~<link rel="canonical"[^>]*>\s*~', '', $html);
            $html = str_replace('</head>', '    <link rel="canonical" href="'.$escape($url).'">'."\n</head>", $html);
            $html = (string) preg_replace_callback(
                '~<meta (property="og:image"|name="twitter:image") content="[^"]*">~',
                static function (array $match) use ($dir, $site, $hub, $escape): string {
                    // The existing scope: all configuration generates one cover per hub.
                    // Do not advertise an image that was not captured.
                    if (! is_file($dir.'/og/cover.png')) {
                        return '';
                    }

                    return '<meta '.$match[1].' content="'.$escape($site.'/'.$hub.'/og/cover.png').'">';
                },
                $html,
            );
            $write($path, $html);
        }

        $write($dir.'/sitemap.xml', $sitemap($urls));
        $allUrls = array_merge($allUrls, $urls);
        $index = json_decode($read($dir.'/search-index.json'), true, 512, JSON_THROW_ON_ERROR);

        foreach ($index as $entry) {
            $entry['url'] = '/'.$hub.$entry['url'];
            $allSearch[] = $entry;
        }
        // Search in each entry stays local. Root exports are discoverability
        // indexes only; the root has no search UI.
        $llms = $read($dir.'/llms.txt');
        $llms = (string) preg_replace_callback(
            '~^- '.preg_quote($site, '~').'(/[^ :]*):~m',
            static function (array $match) use ($site, $hub): string {
                $path = trim($match[1], '/');

                return '- '.$site.'/'.$hub.'/'.($path === '' ? '' : $path.'/').':';
            },
            $llms,
        );
        $write($dir.'/llms.txt', $llms);
        $allLlms[] = "## {$hub}\n".implode("\n", array_filter(explode("\n", $llms), static fn (string $line): bool => str_starts_with($line, '- ')));
        $allFull[] = "# {$hub}\n\n".trim($read($dir.'/llms-full.txt'));
        $allMarkdown[] = "# {$hub}\n\n".trim($read($dir.'/export/docs.md'));
    }

    $write($output.'/sitemap.xml', $sitemap($allUrls));
    $write($output.'/search-index.json', json_encode($allSearch, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
    $write($output.'/llms.txt', "# Laravel Auditor\n\n".implode("\n\n", $allLlms)."\n");
    $write($output.'/llms-full.txt', implode("\n\n---\n\n", $allFull)."\n");
    $write($output.'/export/docs.md', implode("\n\n---\n\n", $allMarkdown)."\n");
    $write($output.'/.nojekyll', '');
    $redirect($output.'/index.html', 'overview', 'overview/');

    foreach ($legacy as $old => $destination) {
        if (! is_file($output.'/'.$destination.'/index.html')) {
            throw new RuntimeException("Missing compatibility target: {$destination}");
        }

        $redirect($output.'/'.$old.'/index.html', $destination, '../'.$destination.'/');
    }
}
