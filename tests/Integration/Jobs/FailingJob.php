<?php

namespace Wyox\GitlabReport\Tests\Integration\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class FailingJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public bool $failValidation = false)
    {
    }

    public function handle(): void
    {
        if ($this->failValidation) {
            throw ValidationException::withMessages(['account' => 'The account has no platform user.']);
        }

        throw new RuntimeException('Import of account 42 failed');
    }
}
