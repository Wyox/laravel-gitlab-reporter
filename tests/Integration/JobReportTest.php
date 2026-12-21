<?php

namespace Wyox\GitlabReport\Tests\Integration;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Wyox\GitlabReport\Tests\Integration\Jobs\FailingJob;

class JobReportTest extends TestCase
{
    protected bool $runningInConsole = true;

    private array $argv;

    protected function setUp(): void
    {
        parent::setUp();

        $this->argv = $_SERVER['argv'];

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });
        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    protected function tearDown(): void
    {
        $_SERVER['argv'] = $this->argv;

        parent::tearDown();
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('database.default', 'testing');
        $app['config']->set('queue.default', 'database');
        $app['config']->set('queue.connections.database', [
            'driver' => 'database',
            'connection' => 'testing',
            'table' => 'jobs',
            'queue' => 'imports',
            'retry_after' => 90,
        ]);
        $app['config']->set('queue.failed', ['driver' => 'database-uuids', 'database' => 'testing', 'table' => 'failed_jobs']);
    }

    public function test_an_exception_in_a_queued_job_is_reported_as_that_job(): void
    {
        $_SERVER['argv'] = ['artisan', 'horizon:work', 'database', '--supervisor=web-1-a1b2:supervisor-1'];
        $this->expectNewIssue();

        $this->runJob(new FailingJob());

        $issue = $this->createdIssue();
        $this->assertSame('BUG: `Import of account 42 failed`', $issue['title']);
        $this->assertStringContainsString('| Job       | `' . FailingJob::class . '` |', $issue['description']);
        $this->assertStringContainsString('| Queue     | `imports` |', $issue['description']);
        $this->assertStringContainsString('| Connection | `database` |', $issue['description']);
        $this->assertStringContainsString('| Attempt   | 1 |', $issue['description']);
        $this->assertStringNotContainsString('supervisor', $issue['description']);
    }

    public function test_a_worker_restart_does_not_open_a_new_issue_for_the_same_job_error(): void
    {
        config()->set('gitlab-report.cache', false);
        $_SERVER['argv'] = ['artisan', 'horizon:work', 'database', '--supervisor=web-1-a1b2:supervisor-1'];
        $this->expectNewIssue();
        $this->runJob(new FailingJob());
        $firstSearch = $this->searchedIdentifier(0);

        $_SERVER['argv'] = ['artisan', 'horizon:work', 'database', '--supervisor=web-1-z9y8:supervisor-1'];
        $this->respondWithOpenIssue(1);
        $this->respond(201, ['id' => 2]);
        $this->runJob(new FailingJob());

        $this->assertSame($firstSearch, $this->searchedIdentifier(2));
    }

    public function test_a_failed_job_hook_reports_exceptions_the_handler_skips_and_reports_each_failure_once(): void
    {
        Queue::failing(fn (JobFailed $event) => app('gitlab.report')->report($event->exception));
        $this->expectNewIssue();
        $this->expectNewIssue();

        $this->runJob(new FailingJob(failValidation: true));
        $this->runJob(new FailingJob());

        $posts = array_values(array_filter($this->history, fn ($t) => $t['request']->getMethod() === 'POST'));
        $this->assertCount(2, $posts);
        $titles = array_map(fn ($t) => json_decode((string) $t['request']->getBody(), true)['title'], $posts);
        $this->assertSame(['BUG: `The account has no platform user.`', 'BUG: `Import of account 42 failed`'], $titles);
    }

    private function runJob(FailingJob $job): void
    {
        dispatch($job);
        $this->artisan('queue:work', ['--once' => true])->run();
    }

    private function searchedIdentifier(int $requestIndex): string
    {
        parse_str($this->history[$requestIndex]['request']->getUri()->getQuery(), $query);

        return $query['search'];
    }
}
