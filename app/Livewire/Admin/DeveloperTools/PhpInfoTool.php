<?php

namespace App\Livewire\Admin\DeveloperTools;

use App\Livewire\Admin\DeveloperTools\Concerns\IsDeveloperTool;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Shows the full phpinfo() output (configuration, extensions, ini values).
 *
 * phpinfo()'s Environment and PHP Variables sections print every environment
 * variable and the current request's headers and cookies without any masking,
 * which would undo the secret masking in EnvironmentTool. So they are left out
 * on the server unless the admin explicitly asks for them.
 */
class PhpInfoTool extends Component
{
    use IsDeveloperTool;

    public bool $includeSecrets = false;

    public function toggleSecrets(): void
    {
        $this->includeSecrets = ! $this->includeSecrets;
    }

    public function render(): View
    {
        $available = $this->phpinfoAvailable();

        return view('filament.admin.developer-tools.php-info-tool', [
            'summary' => $this->summary(),
            'available' => $available,
            'document' => $available ? $this->document() : null,
            'extensions' => $available ? [] : $this->extensions(),
        ]);
    }

    /**
     * phpinfo() can be switched off with disable_functions, in which case
     * function_exists() reports false.
     */
    protected function phpinfoAvailable(): bool
    {
        return function_exists('phpinfo');
    }

    /**
     * A complete HTML document for the sandboxed iframe.
     */
    protected function document(): string
    {
        $flags = $this->includeSecrets
            ? INFO_ALL
            : INFO_ALL & ~(INFO_ENVIRONMENT | INFO_VARIABLES);

        ob_start();

        try {
            phpinfo($flags);
            $output = (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }

        // The CLI (and some SAPIs) print plain text instead of HTML.
        if (! str_contains($output, '<html')) {
            return '<!DOCTYPE html><html><head><meta charset="utf-8"></head>'
                .'<body style="margin:1rem;font:13px/1.5 monospace"><pre style="white-space:pre-wrap">'
                .e($output).'</pre></body></html>';
        }

        if (! $this->includeSecrets) {
            $output = $this->withoutRequestSections($output);
        }

        // Links inside the frame (php.net docs) open in a new tab.
        return str_replace('<head>', '<head><base target="_blank">', $output);
    }

    /**
     * Some SAPIs (Apache) print the request's headers -- cookies and
     * Authorization included -- inside the module list rather than under
     * INFO_VARIABLES, so masking by flag alone would miss them.
     */
    protected function withoutRequestSections(string $html): string
    {
        return preg_replace(
            '#<h2>(?:Apache Environment|HTTP Headers Information)</h2>.*?(?=<h[12]>|</div>\s*</body>)#s',
            '',
            $html,
        ) ?? $html;
    }

    /**
     * @return array<string, string>
     */
    protected function summary(): array
    {
        $opcache = extension_loaded('Zend OPcache')
            ? (filter_var(ini_get('opcache.enable'), FILTER_VALIDATE_BOOLEAN) ? 'enabled' : 'disabled')
            : 'not loaded';

        return [
            'PHP version' => PHP_VERSION,
            'Server API' => PHP_SAPI,
            'Zend Engine' => zend_version(),
            'Laravel' => app()->version(),
            'OS' => php_uname('s').' '.php_uname('r'),
            'php.ini' => php_ini_loaded_file() ?: 'none loaded',
            'Extensions' => (string) count(get_loaded_extensions()),
            'OPcache' => $opcache,
            'memory_limit' => (string) ini_get('memory_limit'),
            'max_execution_time' => (string) ini_get('max_execution_time'),
            'upload_max_filesize' => (string) ini_get('upload_max_filesize'),
            'post_max_size' => (string) ini_get('post_max_size'),
            'Timezone' => date_default_timezone_get(),
        ];
    }

    /**
     * Fallback list for when phpinfo() itself is disabled.
     *
     * @return array<int, string>
     */
    protected function extensions(): array
    {
        $extensions = get_loaded_extensions();
        natcasesort($extensions);

        return array_values($extensions);
    }
}
