<?php

namespace Modules\Monitoring\Services;

use App\Services\DisplayTimezoneService;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;
use Modules\Monitoring\Actions\CountJobs;
use Modules\Monitoring\Actions\ListMasterSupervisors;
use Modules\Monitoring\Actions\ListMeasuredJobs;
use Modules\Monitoring\Actions\ListMeasuredQueues;
use Modules\Monitoring\Actions\ListMonitoredTags;
use Modules\Monitoring\Actions\ListQueueSnapshots;
use Modules\Monitoring\Actions\ListSupervisors;
use Modules\Monitoring\Actions\ReadMetricsSummary;
use Modules\Monitoring\Actions\ReadQueueWaitTimes;
use Modules\Monitoring\Actions\ReadWorkload;
use stdClass;

/**
 * The read-only side of the in-app Horizon dashboard: the headline stats, the queue workload, the supervisors,
 * the measured metrics and the monitored tags. It reads the same Horizon repositories the native dashboard
 * uses, so the numbers are identical; Horizon itself keeps processing the queues.
 *
 * @phpstan-type Stats array{status: 'running'|'paused'|'inactive', processes: int, jobsPerMinute: int, recentJobs: int, failedJobs: int, pausedMasters: int, queueWithMaxRuntime: string|null, queueWithMaxThroughput: string|null, wait: array{queue: string, seconds: int}|null}
 * @phpstan-type Supervisor array{name: string, pid: string, status: string, processes: array<string, int>, options: array<string, mixed>}
 * @phpstan-type Master array{name: string, environment: string|null, pid: string, status: string, supervisors: list<Supervisor>}
 * @phpstan-type Snapshot array{time: int, label: string, throughput: int, runtime: float, wait: float}
 * @phpstan-type Periods array{recentJobs: int, failedJobs: int}
 */
final readonly class HorizonDashboardService
{
    /** How often the dashboard polls its live figures, in milliseconds. */
    public const POLL_INTERVAL = 5_000;

    public function __construct(
        private CountJobs $countJobs,
        private ListMasterSupervisors $listMasterSupervisors,
        private ListSupervisors $listSupervisors,
        private ReadMetricsSummary $readMetricsSummary,
        private ReadQueueWaitTimes $readQueueWaitTimes,
        private ReadWorkload $readWorkload,
        private ListMeasuredJobs $listMeasuredJobs,
        private ListMeasuredQueues $listMeasuredQueues,
        private ListQueueSnapshots $listQueueSnapshots,
        private ListMonitoredTags $listMonitoredTags,
        #[Config('horizon.trim', [])] private mixed $trim,
        private DisplayTimezoneService $displayTimezoneService,
    ) {}

    /**
     * How long, in minutes, Horizon keeps the recent and the recently failed jobs the stats count.
     *
     * @return Periods
     */
    public function periods(): array
    {
        $trim = is_array($this->trim) ? $this->trim : [];

        return [
            'recentJobs' => (int) ($trim['recent'] ?? 60),
            'failedJobs' => (int) ($trim['recent_failed'] ?? $trim['failed'] ?? 10_080),
        ];
    }

    /**
     * The headline figures: overall status, processes, throughput, job counts and the longest queue wait.
     *
     * @return Stats
     */
    public function stats(): array
    {
        $masters = $this->listMasterSupervisors
            ->handle();
        $paused = count(array_filter($masters, fn (stdClass $master): bool => ($master->status ?? null) === 'paused'));
        $metrics = $this->readMetricsSummary
            ->handle();
        $supervisors = $this->listSupervisors
            ->handle();
        $recentJobs = $this->countJobs
            ->handle('recent');
        $failedJobs = $this->countJobs
            ->handle('recently_failed');

        return [
            'status' => $masters === [] ? 'inactive' : ($paused > 0 ? 'paused' : 'running'),
            'processes' => array_sum(array_map(fn (stdClass $supervisor): int => array_sum($this->processes($supervisor)), $supervisors)),
            'jobsPerMinute' => $metrics['jobs_per_minute'],
            'recentJobs' => $recentJobs,
            'failedJobs' => $failedJobs,
            'pausedMasters' => $paused,
            'queueWithMaxRuntime' => $metrics['max_runtime_queue'],
            'queueWithMaxThroughput' => $metrics['max_throughput_queue'],
            'wait' => $this->longestWait(),
        ];
    }

    /**
     * The workload of every queue, by name.
     *
     * @return list<array{name: string, length: int, wait: int, processes: int, split_queues: array<int, array{name: string, wait: int, length: int}>|null}>
     */
    public function workload(): array
    {
        $rows = $this->readWorkload
            ->handle();
        usort($rows, fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        return $rows;
    }

    /**
     * The master supervisors by name, each with its own supervisors by name.
     *
     * @return list<Master>
     */
    public function masters(): array
    {
        $supervisors = [];

        $listedSupervisors = $this->listSupervisors
            ->handle();

        foreach ($listedSupervisors as $supervisor) {
            $supervisors[$this->text($supervisor->master ?? '')][] = [
                'name' => $this->text($supervisor->name ?? ''),
                'pid' => $this->text($supervisor->pid ?? ''),
                'status' => $this->text($supervisor->status ?? ''),
                'processes' => $this->processes($supervisor),
                'options' => $this->options($supervisor),
            ];
        }

        $listedMasters = $this->listMasterSupervisors
            ->handle();

        $masters = array_map(function (stdClass $master) use ($supervisors): array {
            $name = $this->text($master->name ?? '');
            $own = $supervisors[$name] ?? [];
            usort($own, fn (array $a, array $b): int => strcmp($a['name'], $b['name']));
            $environment = $master->environment ?? null;

            return [
                'name' => $name,
                'environment' => is_scalar($environment) ? (string) $environment : null,
                'pid' => $this->text($master->pid ?? ''),
                'status' => $this->text($master->status ?? ''),
                'supervisors' => $own,
            ];
        }, $listedMasters);

        usort($masters, fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        return $masters;
    }

    /**
     * The job classes Horizon has metrics for, alphabetically.
     *
     * @return list<string>
     */
    public function measuredJobs(): array
    {
        $jobs = $this->listMeasuredJobs
            ->handle();
        sort($jobs);

        return $jobs;
    }

    /**
     * The queues Horizon has metrics for, alphabetically.
     *
     * @return list<string>
     */
    public function measuredQueues(): array
    {
        $queues = $this->listMeasuredQueues
            ->handle();
        sort($queues);

        return $queues;
    }

    /**
     * Throughput and runtime (in seconds) of a queue over time, oldest first, with a clock label per point.
     *
     * @return list<Snapshot>
     */
    public function queueSnapshots(string $queue): array
    {
        $snapshots = $this->listQueueSnapshots
            ->handle($queue);

        return array_map(function (stdClass $snapshot): array {
            $time = (int) $this->number($snapshot->time ?? 0);

            return [
                'time' => $time,
                'label' => $this->displayTimezoneService
                    ->formatTimestamp($time, 'H:i'),
                'throughput' => (int) $this->number($snapshot->throughput ?? 0),
                'runtime' => round($this->number($snapshot->runtime ?? 0) / 1000, 3),
                'wait' => $this->number($snapshot->wait ?? 0),
            ];
        }, $snapshots);
    }

    /**
     * The monitored tags with their job counts, by tag.
     *
     * @return list<array{tag: string, count: int}>
     */
    public function monitoredTags(): array
    {
        $tags = $this->listMonitoredTags
            ->handle();
        usort($tags, fn (array $a, array $b): int => strcmp($a['tag'], $b['tag']));

        return $tags;
    }

    /**
     * The queue that takes longest to clear, named without its connection, with the seconds it needs.
     *
     * @return array{queue: string, seconds: int}|null
     */
    private function longestWait(): ?array
    {
        $waits = $this->readQueueWaitTimes
            ->handle();
        arsort($waits);
        $queue = array_key_first($waits);

        return $queue === null ? null : ['queue' => Str::afterLast($queue, ':'), 'seconds' => (int) round($waits[$queue])];
    }

    /**
     * A supervisor's process count per queue.
     *
     * @return array<string, int>
     */
    private function processes(stdClass $supervisor): array
    {
        $processes = [];

        foreach ((array) ($supervisor->processes ?? []) as $queue => $count) {
            $processes[(string) $queue] = (int) $this->number($count);
        }

        return $processes;
    }

    /**
     * A supervisor's configuration (connection, queue, balancing, limits).
     *
     * @return array<string, mixed>
     */
    private function options(stdClass $supervisor): array
    {
        $options = [];

        foreach ((array) ($supervisor->options ?? []) as $key => $value) {
            $options[(string) $key] = $value;
        }

        return $options;
    }

    /**
     * A repository value as text; anything that is not a scalar becomes empty.
     */
    private function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * A repository value as a number; anything that is not numeric becomes zero.
     */
    private function number(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }
}
