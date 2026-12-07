/**
 * define types
 *
 * The JSON shapes of the Horizon dashboard feeds (modules/Monitoring/app/Services). Dates arrive formatted.
 */
export type HorizonStatus = 'running' | 'paused' | 'inactive';

export interface HorizonStats {
    status: HorizonStatus;
    processes: number;
    jobsPerMinute: number;
    recentJobs: number;
    failedJobs: number;
    pausedMasters: number;
    queueWithMaxRuntime: string | null;
    queueWithMaxThroughput: string | null;
    wait: { queue: string; seconds: number } | null;
}

export interface HorizonPeriods {
    recentJobs: number;
    failedJobs: number;
}

export interface HorizonWorkload {
    name: string;
    length: number;
    wait: number;
    processes: number;
}

export interface HorizonJob {
    id: string;
    index: number;
    name: string;
    queue: string;
    status: string;
    tags: string[];
    time: string | null;
    retries: number;
}

export interface HorizonJobPage {
    jobs: HorizonJob[];
    total: number;
}

export interface HorizonSnapshot {
    time: number;
    label: string;
    throughput: number;
    runtime: number;
    wait: number;
}

export interface HorizonTag {
    tag: string;
    count: number;
}
