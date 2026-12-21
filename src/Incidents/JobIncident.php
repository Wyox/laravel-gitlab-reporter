<?php

namespace Wyox\GitlabReport\Incidents;

use Illuminate\Contracts\Queue\Job;
use Throwable;
use Wyox\GitlabReport\Components\CodeExcerptComponent;
use Wyox\GitlabReport\Components\ContextComponent;
use Wyox\GitlabReport\Components\JobSummaryComponent;
use Wyox\GitlabReport\Components\SQLComponent;
use Wyox\GitlabReport\Components\TraceComponent;

class JobIncident extends Incident
{
    public Job $job;

    public function __construct(Throwable $exception, Job $job)
    {
        parent::__construct($exception);
        $this->job = $job;
    }

    /**
     * Signs on the job class rather than the worker's command line: Horizon puts a random supervisor name in the
     * worker's arguments on every restart, which would open a new issue for the same error after each deploy.
     */
    public function signature(): string
    {
        return "job_" . $this->job->resolveName() . "_" . get_class($this->exception) . "_" . $this->normalize($this->message()) . $this->exception->getFile() . ":" . $this->exception->getLine();
    }

    public function components(): array
    {
        return [
            new JobSummaryComponent($this),
            new ContextComponent($this),
            new CodeExcerptComponent($this),
            new SQLComponent($this),
            new TraceComponent($this)
        ];
    }
}
