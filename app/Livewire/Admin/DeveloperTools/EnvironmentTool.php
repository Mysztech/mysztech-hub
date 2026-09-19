<?php

namespace App\Livewire\Admin\DeveloperTools;

use App\Livewire\Admin\DeveloperTools\Concerns\IsDeveloperTool;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * Lists the server's environment variables. Values of anything that looks
 * like a secret are masked on the server, so they never reach the browser
 * unless the admin explicitly reveals them.
 */
class EnvironmentTool extends Component
{
    use IsDeveloperTool;

    private const MASK = '••••••••';

    private const MAX_VALUE_LENGTH = 500;

    private const SENSITIVE_KEYWORDS = [
        'password', 'secret', 'key', 'token', 'api', 'auth', 'credential', 'private',
        'secure', 'salt', 'hash', 'signature', 'jwt', 'oauth',
    ];

    public string $search = '';

    public bool $revealSensitive = false;

    public function toggleReveal(): void
    {
        $this->revealSensitive = ! $this->revealSensitive;
    }

    public function render(): View
    {
        $all = $this->variables();
        $search = trim($this->search);

        $visible = $search === ''
            ? $all
            : array_filter($all, fn (string $value, string $key) => Str::contains($key, $search, ignoreCase: true), ARRAY_FILTER_USE_BOTH);

        $rows = [];

        foreach ($visible as $key => $value) {
            $sensitive = $this->isSensitive($key);

            $rows[] = [
                'key' => $key,
                'sensitive' => $sensitive,
                'value' => $sensitive && ! $this->revealSensitive
                    ? self::MASK
                    : Str::limit($value, self::MAX_VALUE_LENGTH, '… (truncated)'),
            ];
        }

        return view('filament.admin.developer-tools.environment-tool', [
            'rows' => $rows,
            'total' => count($all),
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function variables(): array
    {
        $variables = array_map(
            fn ($value) => $value === null ? 'null' : (string) $value,
            array_merge(getenv(), $_ENV),
        );

        ksort($variables);

        return $variables;
    }

    protected function isSensitive(string $key): bool
    {
        return Str::contains(strtolower($key), self::SENSITIVE_KEYWORDS);
    }
}
