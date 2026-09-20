<?php

use App\Jobs\CleanupCompanyDataJob;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

function cleanupUser(?string $companyId): User
{
    $staff = $companyId ? (new Staff)->forceFill(['company_id' => $companyId]) : null;

    $relation = Mockery::mock(HasOne::class);
    $relation->shouldReceive('withoutGlobalScopes')->andReturnSelf();
    $relation->shouldReceive('first')->andReturn($staff);

    $user = Mockery::mock(User::class)->makePartial();
    $user->id = '01ARZ3NDEKTSV4RRFFQ69G5FAV';
    $user->shouldReceive('staff')->andReturn($relation);

    return $user;
}

test('guests cannot queue a data cleanup', function () {
    Queue::fake();

    $this->postJson('/api/v2/data-cleanup')->assertUnauthorized();

    Queue::assertNothingPushed();
});

test('an authenticated user queues a cleanup for their own company and gets a 202', function () {
    Queue::fake();
    Sanctum::actingAs(cleanupUser('company-1'));

    $this->postJson('/api/v2/data-cleanup')
        ->assertStatus(202)
        ->assertJsonPath('is_success', true)
        ->assertJsonPath('data.company_id', 'company-1');

    // One job per configured command, each for the caller's company.
    $commands = collect(config('data-cleanup.commands'))->pluck('command')->all();

    Queue::assertPushed(CleanupCompanyDataJob::class, count($commands));

    expect(Queue::pushed(CleanupCompanyDataJob::class)->map(fn (CleanupCompanyDataJob $job) => $job->uniqueId())->all())
        ->toBe(array_map(fn (string $command) => "company-1|{$command}", $commands));
});

test('a user without a company cannot queue a cleanup', function () {
    Queue::fake();
    Sanctum::actingAs(cleanupUser(null));

    $this->postJson('/api/v2/data-cleanup')
        ->assertForbidden()
        ->assertJsonPath('is_success', false);

    Queue::assertNothingPushed();
});

test('the cleanup job is unique per company and command', function () {
    $job = new CleanupCompanyDataJob('company-1', 'test:cleanup');

    expect($job->uniqueId())->toBe('company-1|test:cleanup')
        ->and((new CleanupCompanyDataJob('company-1', 'test:other'))->uniqueId())->not->toBe($job->uniqueId())
        ->and((new CleanupCompanyDataJob('company-2', 'test:cleanup'))->uniqueId())->not->toBe($job->uniqueId())
        ->and($job->tries)->toBe(1);
});

test('nothing is queued when no commands are configured', function () {
    config(['data-cleanup.commands' => []]);
    Queue::fake();

    expect(CleanupCompanyDataJob::dispatchForCompany('company-1'))->toBe(0);

    Queue::assertNothingPushed();
});

test('a job only runs its own command', function () {
    config(['data-cleanup.commands' => [
        ['command' => 'test:first', 'company_parameter' => '--company', 'parameters' => []],
        ['command' => 'test:second', 'company_parameter' => '--company', 'parameters' => []],
    ]]);
    Artisan::spy();
    Artisan::shouldReceive('call')->once()->with('test:second', ['--company' => 'company-1'])->andReturn(0);
    Artisan::shouldReceive('output')->andReturn('');
    Log::spy();

    (new CleanupCompanyDataJob('company-1', 'test:second'))->handle();
});

test('a job for a command that is no longer configured runs nothing', function () {
    config(['data-cleanup.commands' => []]);
    Artisan::spy();
    Log::spy();

    (new CleanupCompanyDataJob('company-1', 'test:removed'))->handle();

    Artisan::shouldNotHaveReceived('call');
    Log::shouldHaveReceived('warning')->once();
});

test('the job passes the company id to each command and keeps going when one fails', function () {
    $seen = [];

    Artisan::command('test:cleanup-ok {company_id}', function (string $company_id) use (&$seen) {
        $seen[] = ['ok', $company_id];
    });
    Artisan::command('test:cleanup-fails {--company=}', function () {
        throw new RuntimeException('boom');
    });
    Artisan::command('test:cleanup-last {--flag} {--company=}', function () use (&$seen) {
        $seen[] = ['last', $this->option('flag'), $this->option('company')];
    });

    Log::spy();

    $job = new CleanupCompanyDataJob('company-1', 'test:cleanup-ok');
    $runCommand = new ReflectionMethod($job, 'runCommand');

    foreach ([
        ['command' => 'test:cleanup-ok', 'company_parameter' => 'company_id'],
        ['command' => 'test:cleanup-fails', 'company_parameter' => '--company'],
        ['command' => 'test:cleanup-last', 'company_parameter' => '--company', 'parameters' => ['--flag' => true]],
    ] as $entry) {
        $runCommand->invoke($job, $entry);
    }

    expect($seen)->toBe([['ok', 'company-1'], ['last', true, 'company-1']]);

    Log::shouldHaveReceived('error')->withArgs(
        fn ($message, $context) => $message === 'Company data cleanup command threw' && $context['command'] === 'test:cleanup-fails',
    )->once();
});

test('the job refuses a command that does not declare how the company is passed', function () {
    config(['data-cleanup.commands' => [
        ['command' => 'test:no-company-parameter', 'company_parameter' => null, 'parameters' => []],
        ['command' => 'test:missing-key', 'parameters' => []],
    ]]);
    Artisan::spy();
    Log::spy();

    (new CleanupCompanyDataJob('company-1', 'test:no-company-parameter'))->handle();
    (new CleanupCompanyDataJob('company-1', 'test:missing-key'))->handle();

    Artisan::shouldNotHaveReceived('call');
    Log::shouldHaveReceived('error')->twice();
});

test('every configured cleanup command exists and takes the company as an option or argument', function () {
    foreach (config('data-cleanup.commands') as $entry) {
        expect($entry['company_parameter'])->not->toBeEmpty("{$entry['command']} must be company-scoped");

        $definition = Artisan::all()[$entry['command']]->getDefinition();
        $key = $entry['company_parameter'];

        expect(str_starts_with($key, '--') ? $definition->hasOption(substr($key, 2)) : $definition->hasArgument($key))
            ->toBeTrue("{$entry['command']} has no {$key}");

        foreach (array_keys($entry['parameters']) as $parameter) {
            expect($definition->hasOption(ltrim($parameter, '-')))->toBeTrue("{$entry['command']} has no {$parameter}");
        }
    }
});
