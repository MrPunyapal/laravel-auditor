<?php

declare(strict_types=1);

namespace LaravelAuditor\Context\Snapshots;

use Cron\CronExpression;
use DateTimeZone;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Container\Container;
use RuntimeException;
use Throwable;
use WeakReference;

final class SchedulerSnapshot
{
    /** @var WeakReference<Schedule>|null */
    private ?WeakReference $schedule = null;

    private bool $registrationFailed = false;

    private bool $resolving = false;

    public function observe(Schedule $schedule): void
    {
        if ($this->resolving) {
            $this->schedule = WeakReference::create($schedule);
        }
    }

    /** @return array<string, mixed> */
    public function capture(?Container $resolveFrom = null): array
    {
        // Laravel may cache a partially registered singleton before a resolving callback throws.
        if ($this->registrationFailed) {
            return ['status' => 'unavailable', 'reason' => 'registration_failed', 'records' => []];
        }

        // Do not inspect or resolve recursively from within a registration callback.
        if ($this->resolving) {
            return ['status' => 'unavailable', 'reason' => 'registry_unavailable', 'records' => []];
        }

        $schedule = $this->schedule?->get();

        // The callback alone does not prove the rest of the registration completed.
        // Require both observation during this request and a successful return of that instance.
        if ($schedule === null && $resolveFrom !== null && $resolveFrom->bound(Schedule::class) && ! $resolveFrom->resolved(Schedule::class)) {
            $this->resolving = true;

            try {
                $resolved = $resolveFrom->make(Schedule::class);
                $observed = $this->schedule?->get();

                if ($resolved === $observed) {
                    $schedule = $observed;
                } else {
                    $this->schedule = null;
                }
            } catch (Throwable) {
                $this->schedule = null;
                $this->registrationFailed = true;

                return ['status' => 'unavailable', 'reason' => 'registration_failed', 'records' => []];
            } finally {
                $this->resolving = false;
            }
        }

        if ($schedule === null || $schedule::class !== Schedule::class) {
            return ['status' => 'unavailable', 'reason' => 'registry_unavailable', 'records' => []];
        }

        $records = [];
        $partial = false;

        try {
            foreach ($schedule->events() as $event) {
                if (! in_array($event::class, [Event::class, CallbackEvent::class], true)) {
                    $partial = true;

                    continue;
                }

                $expression = $event->expression;
                $timezone = $event->timezone;
                $record = [
                    'expression' => implode(' ', preg_split('/[ \t]+/', trim($expression, " \t")) ?: []),
                    'timezone' => $timezone instanceof DateTimeZone ? $timezone->getName() : $timezone,
                    'without_overlapping' => $event->withoutOverlapping,
                ];

                if (self::validRecord($record)) {
                    $records[] = $record;
                } else {
                    $partial = true;
                }
            }
        } catch (Throwable) {
            return ['status' => 'unavailable', 'reason' => 'inspection_failed', 'records' => []];
        }

        return ['status' => $partial ? 'partial' : 'observed', 'reason' => $partial ? 'unsupported_metadata' : null, 'records' => $records];
    }

    private static function validRecord(mixed $record): bool
    {
        if (! is_array($record) || count($record) !== 3 || ! array_key_exists('timezone', $record)) {
            return false;
        }

        $expression = $record['expression'] ?? null;
        $timezone = $record['timezone'];

        return is_string($expression)
            && strlen($expression) <= 128
            && preg_match('~^[0-9*/,-]+(?: [0-9*/,-]+){4}$~D', $expression) === 1
            && CronExpression::isValidExpression($expression)
            && ($timezone === null || (is_string($timezone) && in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)))
            && is_bool($record['without_overlapping'] ?? null);
    }

    /** @param array<string, mixed> $snapshot */
    public static function validate(array $snapshot): void
    {
        $records = $snapshot['records'] ?? null;
        $reason = $snapshot['reason'] ?? null;
        $validStatus = match ($snapshot['status'] ?? null) {
            'observed' => $reason === null,
            'partial' => $reason === 'unsupported_metadata',
            'unavailable' => $records === [] && in_array($reason, ['registry_unavailable', 'inspection_failed', 'registration_failed'], true),
            default => false,
        };

        if (! $validStatus || ! is_array($records) || ! array_is_list($records)) {
            throw new RuntimeException('Invalid scheduler snapshot evidence.');
        }
        foreach ($records as $record) {
            if (! self::validRecord($record)) {
                throw new RuntimeException('Invalid scheduler metadata record.');
            }
        }
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @return array{status: string, changed: bool, before: list<mixed>, after: list<mixed>}
     */
    public static function compare(?array $before, ?array $after): array
    {
        $status = match (true) {
            $before === null || $after === null => 'omitted',
            $before['status'] !== 'observed' || $after['status'] !== 'observed' => 'incomplete',
            default => 'compared',
        };
        $old = self::sequence($before['records'] ?? []);
        $new = self::sequence($after['records'] ?? []);
        $changed = $status === 'compared' && $old !== $new;

        return ['status' => $status, 'changed' => $changed, 'before' => $changed ? $old : [], 'after' => $changed ? $new : []];
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return list<mixed>
     */
    private static function sequence(array $records): array
    {
        return array_map(static fn (array $record): array => [
            'expression' => $record['expression'],
            'timezone' => $record['timezone'],
            'without_overlapping' => $record['without_overlapping'],
        ], $records);
    }
}
