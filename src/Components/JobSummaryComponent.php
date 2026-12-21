<?php

namespace Wyox\GitlabReport\Components;

use InvalidArgumentException;
use Wyox\GitlabReport\Incidents\JobIncident;

class JobSummaryComponent extends MarkdownComponent
{
    public function render(): string
    {
        if (!$this->incident instanceof JobIncident) {
            throw new InvalidArgumentException('JobSummaryComponent must have a JobIncident object as $incident property otherwise it cannot render an error');
        }

        $exception = $this->incident->exception;
        $exceptionName = get_class($exception);
        $job = $this->incident->job;
        $message = $this->cell($this->incident->message());
        $jobName = $this->cell($job->resolveName());
        $queue = $this->cell((string) $job->getQueue());
        $connection = $this->cell((string) $job->getConnectionName());
        $attempt = $job->attempts();

        return <<<EOF
#### Exception summary
|  Type     |  Value   |
| :-------- | :------- |
| Type of   | {$exceptionName} |
| Message   | {$message} |
| File      | {$exception->getFile()}:{$exception->getLine()} |
| Job       | {$jobName} |
| Queue     | {$queue} |
| Connection | {$connection} |
| Attempt   | {$attempt} | Identifier: `{$this->incident->hash()}`

EOF;
    }
}
