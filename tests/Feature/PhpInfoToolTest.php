<?php

use App\Livewire\Admin\DeveloperTools\PhpInfoTool;
use App\Models\User;
use Livewire\Livewire;

function phpInfoAdmin(): User
{
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('isAdmin')->andReturn(true);
    $user->shouldReceive('isAdminPanelUser')->andReturn(true);

    return $user;
}

test('the php info tool shows the phpinfo output and a summary of this server', function () {
    $this->actingAs(phpInfoAdmin(), 'admin');

    Livewire::test(PhpInfoTool::class)
        ->assertSuccessful()
        ->assertSee(PHP_VERSION)
        ->assertSee('memory_limit')
        // phpinfo() itself, inside a sandboxed frame (no scripts, no same-origin)
        ->assertSeeHtml('<iframe')
        ->assertSeeHtml('sandbox=""')
        ->assertSee('PHP Version');
});

test('environment variables stay out of the output until they are explicitly included', function () {
    putenv('PHPINFO_TOOL_TEST_SECRET=zz-hunter2-value');
    $_ENV['PHPINFO_TOOL_TEST_SECRET'] = 'zz-hunter2-value';

    try {
        $this->actingAs(phpInfoAdmin(), 'admin');

        Livewire::test(PhpInfoTool::class)
            ->assertDontSee('zz-hunter2-value')
            ->assertDontSee('PHPINFO_TOOL_TEST_SECRET')
            ->call('toggleSecrets')
            ->assertSet('includeSecrets', true)
            ->assertSee('zz-hunter2-value')
            ->call('toggleSecrets')
            ->assertDontSee('zz-hunter2-value');
    } finally {
        putenv('PHPINFO_TOOL_TEST_SECRET');
        unset($_ENV['PHPINFO_TOOL_TEST_SECRET']);
    }
});

test('request header sections that some SAPIs print in the module list are stripped', function () {
    $html = '<html><head><style></style></head><body><div class="center">'
        .'<h2>Some Module</h2><table><tr><td>keep-me</td></tr></table>'
        .'<h2>Apache Environment</h2><table><tr><td>HTTP_COOKIE</td><td>session=abc</td></tr></table>'
        .'<h2>HTTP Headers Information</h2><table><tr><td>Authorization</td><td>Bearer secret-token</td></tr></table>'
        .'<h2>Another Module</h2><table><tr><td>keep-me-too</td></tr></table>'
        .'</div></body></html>';

    $tool = new PhpInfoTool;
    $method = new ReflectionMethod($tool, 'withoutRequestSections');
    $result = $method->invoke($tool, $html);

    expect($result)->toContain('keep-me')
        ->and($result)->toContain('keep-me-too')
        ->and($result)->not->toContain('session=abc')
        ->and($result)->not->toContain('Bearer secret-token')
        ->and($result)->not->toContain('HTTP Headers Information');
});

test('a section at the very end of the page is stripped too', function () {
    $html = '<html><body><div class="center"><h2>Keep</h2><table></table>'
        .'<h2>HTTP Headers Information</h2><table><tr><td>Cookie</td><td>leak</td></tr></table></div></body></html>';

    $tool = new PhpInfoTool;
    $result = (new ReflectionMethod($tool, 'withoutRequestSections'))->invoke($tool, $html);

    expect($result)->not->toContain('leak')->and($result)->toContain('Keep');
});
