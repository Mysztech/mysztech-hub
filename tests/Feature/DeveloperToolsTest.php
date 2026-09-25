<?php

use App\Events\TestEvent;
use App\Filament\Admin\Pages\DeveloperTools;
use App\Jobs\TestQueueJob;
use App\Livewire\Admin\DeveloperTools\BroadcastingTool;
use App\Livewire\Admin\DeveloperTools\EmailTool;
use App\Livewire\Admin\DeveloperTools\EnvironmentTool;
use App\Livewire\Admin\DeveloperTools\PhpInfoTool;
use App\Livewire\Admin\DeveloperTools\QueueTool;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

function developerToolsUser(bool $superAdmin): User
{
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('isAdmin')->andReturn($superAdmin);
    $user->shouldReceive('isAdminPanelUser')->andReturn(true);

    return $user;
}

function actAsSuperAdmin(): void
{
    test()->actingAs(developerToolsUser(true), 'admin');
}

// -----------------------------------------------------------------------------
// Access
// -----------------------------------------------------------------------------

test('only super admins can open the developer tools page', function () {
    expect(DeveloperTools::canAccess())->toBeFalse();

    $this->actingAs(developerToolsUser(false), 'admin');
    expect(DeveloperTools::canAccess())->toBeFalse();

    $this->actingAs(developerToolsUser(true), 'admin');
    expect(DeveloperTools::canAccess())->toBeTrue();
});

test('a customer-panel login does not grant access', function () {
    $this->actingAs(developerToolsUser(true), 'web');

    expect(DeveloperTools::canAccess())->toBeFalse();
});

test('every tool refuses guests and non-super-admins', function (string $component) {
    Livewire::test($component)->assertForbidden();

    $this->actingAs(developerToolsUser(false), 'admin');

    Livewire::test($component)->assertForbidden();
})->with([
    'broadcasting' => BroadcastingTool::class,
    'queue' => QueueTool::class,
    'email' => EmailTool::class,
    'environment' => EnvironmentTool::class,
    'phpinfo' => PhpInfoTool::class,
]);

test('access is re-checked on every request, not just when the tool loads', function () {
    actAsSuperAdmin();

    $component = Livewire::test(QueueTool::class);

    // The admin loses super-admin rights (or the session is swapped) after the tool was loaded.
    $this->actingAs(developerToolsUser(false), 'admin');

    $component->call('flushFailedJobs')->assertForbidden();
});

// -----------------------------------------------------------------------------
// Environment
// -----------------------------------------------------------------------------

test('sensitive environment values stay on the server until revealed', function () {
    putenv('DEV_TOOLS_TEST_SECRET=hunter2-value');
    putenv('DEV_TOOLS_TEST_NAME=plain-visible-value');
    $_ENV['DEV_TOOLS_TEST_SECRET'] = 'hunter2-value';
    $_ENV['DEV_TOOLS_TEST_NAME'] = 'plain-visible-value';

    try {
        actAsSuperAdmin();

        Livewire::test(EnvironmentTool::class)
            ->set('search', 'DEV_TOOLS_TEST')
            ->assertSee('DEV_TOOLS_TEST_SECRET')
            ->assertSee('plain-visible-value')
            ->assertDontSee('hunter2-value')
            ->call('toggleReveal')
            ->assertSee('hunter2-value')
            ->call('toggleReveal')
            ->assertDontSee('hunter2-value');
    } finally {
        putenv('DEV_TOOLS_TEST_SECRET');
        putenv('DEV_TOOLS_TEST_NAME');
        unset($_ENV['DEV_TOOLS_TEST_SECRET'], $_ENV['DEV_TOOLS_TEST_NAME']);
    }
});

test('the environment search filters by variable name', function () {
    $_ENV['DEV_TOOLS_ALPHA'] = '1';
    $_ENV['DEV_TOOLS_BETA'] = '2';

    try {
        actAsSuperAdmin();

        Livewire::test(EnvironmentTool::class)
            ->set('search', 'dev_tools_alp')
            ->assertSee('DEV_TOOLS_ALPHA')
            ->assertDontSee('DEV_TOOLS_BETA');
    } finally {
        unset($_ENV['DEV_TOOLS_ALPHA'], $_ENV['DEV_TOOLS_BETA']);
    }
});

// -----------------------------------------------------------------------------
// Queue
// -----------------------------------------------------------------------------

test('the queue tool dispatches the requested number of test jobs', function () {
    Queue::fake();
    actAsSuperAdmin();

    $component = Livewire::test(QueueTool::class)
        ->set('message', 'hello')
        ->set('queueName', 'emails')
        ->set('count', 3)
        ->call('dispatchJobs')
        ->assertHasNoErrors();

    Queue::assertPushedOn('emails', TestQueueJob::class);
    Queue::assertPushed(TestQueueJob::class, 3);

    expect($component->get('dispatched'))->toHaveCount(3);
});

test('the default queue is used when no queue name is changed', function () {
    Queue::fake();
    actAsSuperAdmin();

    Livewire::test(QueueTool::class)->call('dispatchJobs')->assertHasNoErrors();

    Queue::assertPushedOn(null, TestQueueJob::class);
});

test('the queue tool rejects bad input without dispatching anything', function () {
    Queue::fake();
    actAsSuperAdmin();

    Livewire::test(QueueTool::class)
        ->set('message', '')
        ->set('queueName', 'no spaces/allowed')
        ->set('delay', -1)
        ->set('count', 500)
        ->call('dispatchJobs')
        ->assertHasErrors(['message', 'queueName', 'delay', 'count']);

    Queue::assertNothingPushed();
});

test('the queue tool only keeps the latest dispatched jobs', function () {
    Queue::fake();
    actAsSuperAdmin();

    $component = Livewire::test(QueueTool::class)->set('count', 50)->call('dispatchJobs');

    expect($component->get('dispatched'))->toHaveCount(20);
});

// -----------------------------------------------------------------------------
// Broadcasting
// -----------------------------------------------------------------------------

test('the broadcasting tool never shows the app secret in full', function () {
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.secret' => 'super-secret-value',
    ]);
    actAsSuperAdmin();

    Livewire::test(BroadcastingTool::class)
        ->assertSee('supe****')
        ->assertDontSee('super-secret-value');
});

test('the connection test explains when the default connection is not Reverb', function () {
    config(['broadcasting.default' => 'log']);
    actAsSuperAdmin();

    $result = Livewire::test(BroadcastingTool::class)->call('testConnection')->get('connectionResult');

    expect($result['success'])->toBeFalse()
        ->and($result['message'])->toContain('not Reverb');
});

test('the connection test reports missing credentials without calling out', function () {
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'a-key',
        'broadcasting.connections.reverb.app_id' => 'an-id',
        'broadcasting.connections.reverb.secret' => null,
    ]);
    actAsSuperAdmin();

    $result = Livewire::test(BroadcastingTool::class)->call('testConnection')->get('connectionResult');

    expect($result['success'])->toBeFalse()
        ->and($result['message'])->toContain('incomplete');
});

test('the broadcasting tool dispatches a test event with the given message', function () {
    Event::fake([TestEvent::class]);
    actAsSuperAdmin();

    Livewire::test(BroadcastingTool::class)
        ->set('message', 'ping from the test')
        ->call('sendTestBroadcast')
        ->assertHasNoErrors();

    Event::assertDispatched(TestEvent::class, fn (TestEvent $event) => $event->message === 'ping from the test');
});

test('the broadcasting tool requires a message', function () {
    Event::fake([TestEvent::class]);
    actAsSuperAdmin();

    Livewire::test(BroadcastingTool::class)
        ->set('message', '')
        ->call('sendTestBroadcast')
        ->assertHasErrors(['message' => 'required']);

    Event::assertNotDispatched(TestEvent::class);
});
