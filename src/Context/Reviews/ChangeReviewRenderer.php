<?php

declare(strict_types=1);

namespace LaravelAuditor\Context\Reviews;

use RuntimeException;

/**
 * Presents existing review evidence without promoting observations to findings.
 */
final class ChangeReviewRenderer
{
    /**
     * @param  array<string, mixed>  $review
     */
    public static function render(array $review, string $format): string
    {
        if ($format === 'json') {
            return json_encode($review, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL;
        }

        if (! in_array($format, ['markdown', 'text'], true)) {
            throw new RuntimeException('Unknown review format. Use json, markdown, or text.');
        }

        $markdown = $format === 'markdown';
        $summary = $review['summary'];
        $results = $review['results'];
        $comparison = $results['snapshot_comparison'];
        $changes = $comparison['changes'];
        $lines = [
            ($markdown ? '# ' : '').'Laravel Auditor Change Review',
            '',
            'Structural evidence only. Deployment safety has not been verified.',
            'Structural changes present: '.($summary['structural_changes_present'] ? 'yes' : 'no'),
            '',
            self::heading('Coverage', $markdown),
        ];

        foreach ($review['coverage'] as $section => $covered) {
            $lines[] = '- '.str_replace('_', ' ', (string) $section).': '.($covered ? 'included' : 'not included');
        }

        $lines[] = '';
        $lines[] = self::heading('Capture provenance', $markdown);

        if (isset($comparison['provenance'])) {
            $lines[] = '- Before: '.self::value($comparison['provenance']['before'], $markdown);
            $lines[] = '- After: '.self::value($comparison['provenance']['after'], $markdown);
            $lines[] = '- Route cache matches: '.self::comparisonStatus($comparison['provenance']['route_cache_matches']);
            $lines[] = '- Runtime versions match: '.self::comparisonStatus($comparison['provenance']['runtime_versions_match']);
            $lines[] = '- '.self::value($comparison['provenance']['note'], $markdown);
        } else {
            $lines[] = 'Unknown capture conditions.';
        }

        if (isset($results['git_review'])) {
            $git = $results['git_review'];
            $lines[] = '';
            $lines[] = self::heading('Git artifact review', $markdown);
            $lines[] = '- Merge base: '.self::value($git['merge_base'], $markdown);
            $lines[] = '- HEAD: '.self::value($git['head'], $markdown);
            $lines[] = 'Changed files: '.$git['file_count'];

            foreach ($git['changed_files'] as $file) {
                $lines[] = '- '.self::value($file, $markdown);
            }

            foreach ($git['limitations'] as $limitation) {
                $lines[] = '- '.self::value($limitation, $markdown);
            }
        }

        $lines[] = '';
        $lines[] = self::heading('Routes and authorization', $markdown);

        foreach (['added', 'removed', 'modified'] as $kind) {
            $lines[] = ucfirst($kind).' routes: '.count($changes['routes'][$kind]);

            foreach ($changes['routes'][$kind] as $route) {
                $identity = $kind === 'modified' ? $route['identity'] : $route;
                $lines[] = '- '.self::value(implode(', ', $identity['methods']), $markdown).' '.self::value($identity['uri'], $markdown)
                    .' (domain: '.self::value($identity['domain'], $markdown).')';

                if ($kind === 'modified') {
                    foreach (['name', 'action', 'middleware', 'resolved_middleware'] as $field) {
                        if ($route['before'][$field] !== $route['after'][$field]) {
                            $lines[] = '  - '.str_replace('_', ' ', $field).': '.self::value($route['before'][$field], $markdown)
                                .' → '.self::value($route['after'][$field], $markdown);
                        }
                    }
                } else {
                    $lines[] = '  - Action: '.self::value($route['action'], $markdown);
                    $lines[] = '  - Resolved middleware: '.self::value($route['resolved_middleware'], $markdown);
                }
            }
        }

        $lines[] = 'Route registration order changed: '.($changes['route_order']['changed'] ? 'yes' : 'no');

        if ($changes['route_order']['changed']) {
            $lines[] = '- Before: '.self::value($changes['route_order']['before'], $markdown);
            $lines[] = '- After: '.self::value($changes['route_order']['after'], $markdown);
        }

        foreach ($changes['authorization'] as $section => $diff) {
            if (($comparison['authorization_evidence'][$section]['status'] ?? 'incomplete') !== 'compared') {
                $lines[] = '- '.str_replace('_', ' ', (string) $section).': not compared; authorization evidence is incomplete or legacy.';

                continue;
            }

            foreach ($diff as $kind => $entries) {
                foreach ($entries as $key => $entry) {
                    $lines[] = '- '.str_replace('_', ' ', (string) $section).' '.$kind.': '
                        .(is_string($key) ? self::value($key, $markdown).' — ' : '').self::value($entry, $markdown);
                }
            }
        }

        if (isset($changes['configuration'])) {
            $configuration = $changes['configuration'];
            $lines[] = '';
            $lines[] = self::heading('Configuration compatibility', $markdown);

            if ($configuration['status'] === 'omitted') {
                $lines[] = 'Not compared: configuration evidence was omitted from one or both snapshots.';
            } else {
                $lines[] = $configuration['complete']
                    ? 'Comparison coverage: complete.'
                    : 'Comparison coverage: partial; some configuration categories lack comparable evidence.';

                foreach ($configuration['changed'] as $change) {
                    $lines[] = '- Changed '.self::value($change['key'], $markdown).': '.self::value($change['before'], $markdown).' → '.self::value($change['after'], $markdown);
                }
                foreach ($configuration['unchanged'] as $key) {
                    $lines[] = '- Unchanged '.self::value($key, $markdown);
                }
                foreach ($configuration['evidence'] as $item) {
                    $lines[] = '- Evidence '.self::value($item['key'], $markdown).': '.self::value($item['before_status'], $markdown).' → '.self::value($item['after_status'], $markdown);
                }
            }
        }

        if (isset($changes['queue_jobs'])) {
            $jobs = $changes['queue_jobs'];
            $lines[] = '';
            $lines[] = self::heading('Direct queue job declarations', $markdown);

            if ($jobs['status'] !== 'compared') {
                $lines[] = 'Queue job evidence is '.$jobs['status'].'. Declaration differences are withheld.';
            } else {
                foreach (['added', 'removed', 'modified'] as $kind) {
                    $lines[] = ucfirst($kind).' declarations: '.count($jobs[$kind]);
                    foreach ($jobs[$kind] as $entry) {
                        $lines[] = '- '.self::value($entry, $markdown);
                    }
                }
            }
        }

        if (isset($changes['scheduler'])) {
            $scheduler = $changes['scheduler'];
            $lines[] = '';
            $lines[] = self::heading('Scheduler metadata', $markdown);

            if ($scheduler['status'] !== 'compared') {
                $lines[] = 'Scheduler evidence is '.$scheduler['status'].'. Sequence differences are withheld.';
            } elseif ($scheduler['changed']) {
                $lines[] = 'The observed metadata sequence changed.';
                $lines[] = '- Before: '.self::value($scheduler['before'], $markdown);
                $lines[] = '- After: '.self::value($scheduler['after'], $markdown);
            } else {
                $lines[] = 'The observed metadata sequence is unchanged.';
            }
        }

        if (isset($changes['registered_events'])) {
            $events = $changes['registered_events'];
            $lines[] = '';
            $lines[] = self::heading('Registered event listeners', $markdown);
            $lines[] = 'Comparison: '.$events['status'];

            if ($events['status'] === 'compared') {
                foreach (['added', 'removed', 'modified'] as $kind) {
                    foreach ($events[$kind] as $event => $listeners) {
                        $lines[] = '- '.$kind.' '.self::value($event, $markdown).' '.self::value($listeners, $markdown);
                    }
                }
            } else {
                $lines[] = 'Listener differences withheld because evidence is incomplete or omitted.';
            }
        }

        if (isset($changes['dependencies'])) {
            $dependencies = $changes['dependencies'];
            $lines[] = '';
            $lines[] = self::heading('Composer dependencies', $markdown);

            if ($dependencies['status'] === 'omitted') {
                $lines[] = 'Not compared: Composer dependency snapshots were not requested on both sides.';
            } elseif ($dependencies['status'] === 'incomplete') {
                $lines[] = 'Not compared: Composer dependency evidence is incomplete; package differences are withheld.';

                foreach (['before' => 'Before', 'after' => 'After'] as $side => $label) {
                    $evidence = $dependencies['evidence'][$side];
                    $lines[] = $label.' evidence: '.self::value($evidence['status'], $markdown)
                        .(isset($evidence['reason']) ? ' ('.self::value($evidence['reason'], $markdown).')' : '');
                }
            } else {
                foreach (['added' => 'Added', 'removed' => 'Removed'] as $kind => $label) {
                    $lines[] = $label.' packages: '.count($dependencies[$kind]);

                    foreach ($dependencies[$kind] as $entry) {
                        $lines[] = '- '.$label.' '.self::value($entry['name'], $markdown).' '.$entry['version']
                            .' ('.str_replace('_', ' ', $entry['scope']).', '.$entry['relationship'].')';
                    }
                }

                $lines[] = 'Modified packages: '.count($dependencies['modified']);
                foreach ($dependencies['modified'] as $entry) {
                    $before = $entry['before'];
                    $after = $entry['after'];
                    $lines[] = '- '.self::value($entry['name'], $markdown).': '
                        .$before['version'].' ('.str_replace('_', ' ', $before['scope']).', '.$before['relationship'].') → '
                        .$after['version'].' ('.str_replace('_', ' ', $after['scope']).', '.$after['relationship'].')';
                }
            }
        }

        $lines[] = '';
        $lines[] = self::heading('Database schema and migration risk', $markdown);

        if ($results['migration_risk'] === null) {
            $lines[] = 'Not reviewed: schema-enabled snapshots were not supplied.';
        } else {
            $risk = $results['migration_risk'];
            $lines[] = 'Driver: '.self::value($risk['driver'], $markdown);
            foreach (['added', 'removed', 'modified'] as $kind) {
                $lines[] = ucfirst($kind).' tables: '.count($changes['schema'][$kind]);

                foreach ($changes['schema'][$kind] as $table) {
                    $identity = $kind === 'modified' ? $table['after'] : $table;
                    $lines[] = '- '.self::value($identity['schema'] === null ? $identity['name'] : $identity['schema'].'.'.$identity['name'], $markdown);
                }
            }

            $lines[] = 'Potential migration risk indicators: '.count($risk['indicators']);

            // Preserve deterministic order within each level, with high-priority observations first.
            foreach (['high', 'review'] as $level) {
                foreach ($risk['indicators'] as $indicator) {
                    if ($indicator['level'] !== $level) {
                        continue;
                    }

                    $location = array_filter([$indicator['schema'], $indicator['table'], $indicator['column']], static fn (mixed $part): bool => $part !== null);
                    $lines[] = '- '.strtoupper($level).' '.self::value(implode('.', $location), $markdown).': '.self::value($indicator['code'], $markdown)
                        .' — '.self::value($indicator['message'], $markdown);
                    $lines[] = '  - Verify: '.self::value($indicator['verify'], $markdown);

                    if (isset($indicator['constraint'])) {
                        $lines[] = '  - Constraint: '.self::value($indicator['constraint'], $markdown);
                    }
                }
            }

            if (isset($risk['source_review'])) {
                $lines[] = self::heading('Selected migration source (not executed)', $markdown);

                foreach ($risk['source_review']['files'] as $file) {
                    $lines[] = '- '.self::value($file['file'], $markdown).' (coverage: '.self::value($file['coverage'], $markdown).')';

                    foreach ($file['indicators'] as $indicator) {
                        $lines[] = '  - '.self::value($indicator, $markdown);
                    }
                }

                foreach ($risk['source_review']['limitations'] as $limitation) {
                    $lines[] = '- '.self::value($limitation, $markdown);
                }
            }

            if (isset($risk['driver_review'])) {
                $lines[] = self::heading('Conditional driver guidance', $markdown);

                if (! $risk['driver_review']['supported_guidance']) {
                    $lines[] = 'Driver guidance is unavailable for this database driver.';
                } elseif ($risk['driver_review']['questions'] === []) {
                    $lines[] = 'No driver guidance questions matched the structural indicators.';
                }

                foreach ($risk['driver_review']['questions'] as $question) {
                    $lines[] = '- '.self::value($question, $markdown);
                }

                foreach ($risk['driver_review']['limitations'] as $limitation) {
                    $lines[] = '- '.self::value($limitation, $markdown);
                }
            }

            foreach ($risk['limitations'] as $limitation) {
                $lines[] = '- '.self::value($limitation, $markdown);
            }
        }

        $lines[] = '';
        $lines[] = self::heading('Supplied findings (not independently verified)', $markdown);

        if ($results['finding_review'] === null) {
            $lines[] = 'Not reviewed: no findings file was supplied.';
        } else {
            $findingReview = $results['finding_review'];
            $baselineStates = [];
            $lines[] = 'Findings supplied: '.$summary['findings_count'];

            if ($summary['baseline'] !== null) {
                $baseline = $summary['baseline'];
                $lines[] = sprintf('Baseline: %d new, %d persistent, %d absent from the current findings file.', $baseline['new'], $baseline['persistent'], $baseline['absent']);

                $baselineStates = array_column($findingReview['baseline']['states'] ?? [], 'state', 'id');
                foreach ($findingReview['baseline']['regressions'] ?? [] as $regression) {
                    $changes = [];

                    if ($regression['severity_increased']) {
                        $changes[] = 'severity increased from '.self::value($regression['previous_severity'], $markdown)
                            .' to '.self::value($regression['current_severity'], $markdown);
                    }

                    if ($regression['reopened']) {
                        $changes[] = 'reopened from '.self::value($regression['previous_status'], $markdown);
                    }
                    $lines[] = '- Regression: '.self::value($regression['id'], $markdown).' ('.implode('; ', $changes).')';
                }

                foreach ($findingReview['baseline']['absent'] as $absent) {
                    $lines[] = '- Absent: '.self::value($absent['id'], $markdown).' — '.self::value($absent['title'], $markdown);
                }

                foreach ($findingReview['baseline']['notes'] as $note) {
                    $lines[] = '- '.self::value($note, $markdown);
                }
            } else {
                $lines[] = 'Historical baseline not supplied.';
            }

            $newIds = $findingReview['baseline'] === null ? [] : array_column($findingReview['baseline']['new'], 'id');

            foreach ($findingReview['findings'] as $finding) {
                $state = $baselineStates[$finding['id']] ?? (in_array($finding['id'], $newIds, true) ? 'new' : 'persistent');
                $state = $findingReview['baseline'] === null ? '' : '['.strtoupper($state).'] ';
                $lines[] = '- '.$state.self::value($finding['id'], $markdown).' ['.self::value($finding['severity'], $markdown).'] '
                    .self::value($finding['title'], $markdown).' (status: '.self::value($finding['status'], $markdown)
                    .', confidence: '.self::value($finding['confidence'], $markdown).')';

                foreach ($finding['evidence'] as $evidence) {
                    $lines[] = '  - Evidence: '.self::value($evidence, $markdown);
                }
            }
        }

        $lines[] = '';
        $lines[] = self::heading('Limitations', $markdown);

        foreach ($review['limitations'] as $limitation) {
            $lines[] = '- '.self::value($limitation, $markdown);
        }

        return implode(PHP_EOL, $lines).PHP_EOL;
    }

    private static function heading(string $title, bool $markdown): string
    {
        return ($markdown ? '## ' : '').$title;
    }

    private static function comparisonStatus(?bool $match): string
    {
        return match ($match) {
            true => 'yes',
            false => 'no',
            null => 'unknown',
        };
    }

    /**
     * Encode untrusted metadata on a single line, including control and Unicode
     * formatting characters. Prevent Markdown code-span termination.
     */
    private static function value(mixed $value, bool $markdown): string
    {
        $encoded = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        if (is_string($value)) {
            $encoded = substr($encoded, 1, -1);
        }

        if ($encoded === '') {
            $encoded = '""';
        }

        $encoded = str_replace([chr(127), '##['], ['\u007f', '\u0023#['], $encoded);

        return $markdown ? chr(96).str_replace(chr(96), '\u0060', $encoded).chr(96) : $encoded;
    }
}
