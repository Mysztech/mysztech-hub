<?php

use App\Filament\Admin\Actions\CopyToClipboardAction;
use App\Filament\Admin\Resources\PendingChangeTraces\Pages\ListPendingChangeTraces;
use App\Models\PendingChangeTrace;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    $this->created = [];

    if (! Schema::hasTable('permissions')) {
        (require database_path('migrations/2024_05_21_181138_create_permission_tables.php'))->up();
        $this->created[] = 'permissions';
    }

    if (! Schema::hasTable('pending_change_traces')) {
        (require database_path('migrations/2026_09_20_000000_create_pending_change_traces_table.php'))->up();
        $this->created[] = 'pending_change_traces';
    }

    $user = new class extends User
    {
        public function isAdmin(): bool
        {
            return true;
        }
    };
    $user->id = 1;
    Auth::guard('admin')->setUser($user);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

afterEach(function () {
    foreach (array_reverse($this->created) as $table) {
        if ($table === 'permissions') {
            (require database_path('migrations/2024_05_21_181138_create_permission_tables.php'))->down();
        } else {
            Schema::dropIfExists($table);
        }
    }

    Auth::guard('admin')->logout();
});

/**
 * Text that breaks a naive embed: double and single quotes, angle brackets, an
 * ampersand, backslashes, newlines, a closing script tag, JS line separators
 * and non-ASCII characters. Sync payloads contain all of these (JSON, names,
 * user agents).
 */
function hostileClipboardText(): string
{
    return "SYNC CHANGE TRACE\n"
        .'received: {"name":"O\'Brien & Sons <b>bold</b>","path":"C:\temp\new","note":"line1\nline2"}'."\n"
        ."</script><script>alert(1)</script> \u{2028} \u{2029} café 咖啡 \${not_a_template} `tick`\n";
}

/**
 * The rendered button as a browser would parse it.
 */
function parsedButton(string $html): array
{
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?><body>'.$html.'</body>');
    libxml_clear_errors();

    $body = $dom->getElementsByTagName('body')->item(0);

    return [
        'buttons' => iterator_to_array($dom->getElementsByTagName('button')),
        // anything in the body that is not inside a button would show on the page
        'outside' => trim(collect($body->childNodes)
            ->reject(fn (DOMNode $node): bool => $node->nodeName === 'button')
            ->map(fn (DOMNode $node): string => $node->textContent)
            ->implode('')),
        'scripts' => $dom->getElementsByTagName('script')->length,
    ];
}

test('the copy button keeps its whole handler inside the click attribute whatever the text holds', function () {
    $html = CopyToClipboardAction::make(hostileClipboardText())->livewire(Livewire::test(ListPendingChangeTraces::class)->instance())->toHtml();

    $parsed = parsedButton((string) $html);

    // one button, nothing spilling out of it as visible text, no injected script
    expect($parsed['buttons'])->toHaveCount(1)
        ->and($parsed['outside'])->toBe('')
        ->and($parsed['scripts'])->toBe(0);

    $handler = $parsed['buttons'][0]->getAttribute('x-on:click');

    expect($handler)->toStartWith('(async () => {')
        ->toContain('navigator.clipboard.writeText')
        // the whole script arrived: not cut off at the first quote
        ->toEndWith('})()');
});

test('the text embedded in the handler is exactly the text that was given', function () {
    $node = trim((string) shell_exec(PHP_OS_FAMILY === 'Windows' ? 'where node 2>NUL' : 'command -v node'));

    if ($node === '') {
        $this->markTestSkipped('node is not available to evaluate the handler.');
    }

    $text = hostileClipboardText();
    $html = CopyToClipboardAction::make($text)->livewire(Livewire::test(ListPendingChangeTraces::class)->instance())->toHtml();
    $handler = parsedButton((string) $html)['buttons'][0]->getAttribute('x-on:click');

    // The browser hands the attribute value to Alpine as JavaScript. Run the
    // same source with stand-ins for the clipboard and notification, and print
    // what would have been copied.
    $script = <<<'JS'
    const source = require('fs').readFileSync(0, 'utf8')
    let copied = null
    Object.defineProperty(globalThis, 'navigator', { configurable: true, value: { clipboard: { writeText: async (value) => { copied = value } } } })
    global.FilamentNotification = class { title() { return this } body() { return this } success() { return this } danger() { return this } send() { return this } }
    global.document = {}
    ;(0, eval)(source).then(() => process.stdout.write(JSON.stringify(copied)))
    JS;

    $file = tempnam(sys_get_temp_dir(), 'copy').'.cjs';
    file_put_contents($file, $script);

    $process = proc_open([$node, $file], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    fwrite($pipes[0], $handler);
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    proc_close($process);
    unlink($file);

    expect($errors)->toBe('')
        ->and(json_decode($output))->toBe($text);
});

test('the View slide-over on the sync change traces renders a working copy button', function () {
    $trace = PendingChangeTrace::create([
        'batch_id' => (string) Str::ulid(),
        'change_id' => (string) Str::ulid(),
        'model_name' => 'Sale',
        'model_id' => (string) Str::ulid(),
        'operation' => 'updated',
        'outcome' => PendingChangeTrace::OUTCOME_APPLIED,
        'user_agent' => 'Dart/3.11 (dart:io) "quoted" \'apostrophe\'',
        'meta' => ['received' => ['name' => 'O\'Brien "The Boss"', 'note' => "two\nlines"]],
        'created_at' => now(),
    ]);

    $page = Livewire::test(ListPendingChangeTraces::class)->mountTableAction('view', $trace)->assertSuccessful();

    $button = $page->instance()->getMountedAction()->getModalFooterActions()['copyDetails'];
    $parsed = parsedButton((string) $button->toHtml());

    expect($parsed['buttons'])->toHaveCount(1)
        ->and($parsed['outside'])->toBe('')
        ->and($parsed['buttons'][0]->getAttribute('x-on:click'))->toEndWith('})()');
});
