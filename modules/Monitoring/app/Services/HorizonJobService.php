<?php

namespace Modules\Monitoring\Services;

use App\Services\ActivityLogService;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Modules\Monitoring\Actions\CountJobs;
use Modules\Monitoring\Actions\DispatchFailedJobRetry;
use Modules\Monitoring\Actions\FindJob;
use Modules\Monitoring\Actions\ListJobs;
use stdClass;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The jobs side of the in-app Horizon dashboard: the recent, failed, pending, completed and silenced lists,
 * one job's details, and retrying a failed job. Horizon's unix timestamps are turned into local date-times
 * here, so the browser shows them as they come.
 *
 * @phpstan-type JobList 'recent'|'failed'|'pending'|'completed'|'silenced'
 * @phpstan-type JobRow array{id: string, index: int, name: string, queue: string, status: string, tags: list<string>, time: string|null, retries: int}
 * @phpstan-type JobDetail array{id: string, index: int, name: string, queue: string, status: string, tags: list<string>, time: string|null, retries: int, connection: string, reserved_at: string|null, completed_at: string|null, failed_at: string|null, exception: string|null, context: mixed, payload: mixed, retried_by: list<array{id: string, status: string, retried_at: string|null}>}
 */
final readonly class HorizonJobService
{
    /** The job lists Horizon keeps. */
    public const LISTS = ['recent', 'failed', 'pending', 'completed', 'silenced'];

    public function __construct(
        private ListJobs $listJobs,
        private CountJobs $countJobs,
        private FindJob $findJob,
        private DispatchFailedJobRetry $dispatchFailedJobRetry,
        private ActivityLogService $activityLogService,
        #[Config('app.timezone')] private string $timezone,
    ) {}

    /**
     * One page of a job list, after the given list index (from the newest when null), with the list's total.
     *
     * @param  JobList  $list
     * @return array{jobs: list<JobRow>, total: int}
     */
    public function list(string $list, ?int $afterIndex): array
    {
        $jobs = $this->listJobs
            ->handle($list, $afterIndex);
        $total = $this->countJobs
            ->handle($list);

        return [
            'jobs' => array_map(fn (stdClass $job): array => $this->row($job), $jobs),
            'total' => $total,
        ];
    }

    /**
     * Everything Horizon remembers of one job: its decoded payload, exception, context and retries.
     *
     * @return JobDetail
     *
     * @throws NotFoundHttpException When Horizon no longer has the job.
     */
    public function show(string $id): array
    {
        $job = $this->findJob
            ->handle($id);

        if ($job === null) {
            throw new NotFoundHttpException('Job not found.');
        }

        $exception = $job->exception ?? null;

        return [
            ...$this->row($job),
            'connection' => $this->text($job->connection ?? ''),
            'reserved_at' => $this->date($job->reserved_at ?? null),
            'completed_at' => $this->date($job->completed_at ?? null),
            'failed_at' => $this->date($job->failed_at ?? null),
            'exception' => is_string($exception) && $exception !== '' ? $exception : null,
            'context' => $this->decode($job->context ?? null),
            'payload' => $this->decode($job->payload ?? null),
            'retried_by' => array_map(fn (array $retry): array => [
                'id' => $this->text($retry['id'] ?? ''),
                'status' => $this->text($retry['status'] ?? ''),
                'retried_at' => $this->date($retry['retried_at'] ?? null),
            ], $this->retries($job)),
        ];
    }

    /**
     * Push a failed job back onto its queue through Horizon and record it in the audit trail.
     *
     * @throws NotFoundHttpException When the job is unknown or did not fail.
     */
    public function retry(string $id): void
    {
        $job = $this->findJob
            ->handle($id);

        if ($job === null || ($job->status ?? null) !== 'failed') {
            throw new NotFoundHttpException('Failed job not found.');
        }

        $this->dispatchFailedJobRetry
            ->handle($id);

        $this->activityLogService
            ->log('retried', context: [
                'module' => 'horizon',
                'job_id' => $id,
                'job' => $this->text($job->name ?? ''),
                'queue' => $this->text($job->queue ?? ''),
            ]);
    }

    /**
     * A job as the lists show it: the time is when it failed, completed or was reserved, whichever came last.
     *
     * @return JobRow
     */
    private function row(stdClass $job): array
    {
        $payload = $this->decode($job->payload ?? null);
        $tags = is_array($payload) && is_array($payload['tags'] ?? null) ? $payload['tags'] : [];

        return [
            'id' => $this->text($job->id ?? ''),
            'index' => (int) (is_numeric($job->index ?? null) ? $job->index : 0),
            'name' => $this->text($job->name ?? ''),
            'queue' => $this->text($job->queue ?? ''),
            'status' => $this->text($job->status ?? ''),
            'tags' => array_values(array_map(fn (mixed $tag): string => $this->text($tag), $tags)),
            'time' => $this->date($job->failed_at ?? null) ?? $this->date($job->completed_at ?? null) ?? $this->date($job->reserved_at ?? null),
            'retries' => count($this->retries($job)),
        ];
    }

    /**
     * The retries Horizon recorded for a failed job.
     *
     * @return list<array<array-key, mixed>>
     */
    private function retries(stdClass $job): array
    {
        $retries = $this->decode($job->retried_by ?? null);

        return is_array($retries) ? array_values(array_filter($retries, is_array(...))) : [];
    }

    /**
     * A Horizon unix timestamp (seconds, possibly fractional, often as text) as a local date-time.
     */
    private function date(mixed $timestamp): ?string
    {
        if (! is_numeric($timestamp) || (float) $timestamp <= 0) {
            return null;
        }

        return CarbonImmutable::createFromTimestamp((float) $timestamp, $this->timezone)->format('Y-m-d H:i:s');
    }

    /**
     * A JSON column decoded to arrays; null when empty or not JSON.
     */
    private function decode(mixed $json): mixed
    {
        return is_string($json) && $json !== '' ? json_decode($json, true) : null;
    }

    /**
     * A repository value as text; anything that is not a scalar becomes empty.
     */
    private function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
