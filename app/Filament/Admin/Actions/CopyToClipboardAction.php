<?php

namespace App\Filament\Admin\Actions;

use Filament\Actions\Action;
use Illuminate\Support\Js;

/**
 * A button that puts a piece of text on the clipboard, for the "Copy details"
 * button in the log slide-overs.
 *
 * The copy runs in the browser, so it works anywhere an action can be shown
 * (a modal footer, a table row) without a Livewire round trip or a
 * page-level listener.
 */
class CopyToClipboardAction
{
    public static function make(string $text, string $name = 'copyDetails', string $label = 'Copy details'): Action
    {
        // Js::from() gives a single-quoted literal with every quote, apostrophe,
        // angle bracket and ampersand escaped. That matters: Filament writes the
        // handler into an x-on:click attribute without escaping it, so a raw
        // double quote in the report would end the attribute early, leaving a
        // broken script and the rest of it showing as text outside the modal.
        $text = Js::from(mb_convert_encoding($text, 'UTF-8', 'UTF-8'));

        // Falls back to a hidden textarea when the clipboard API is unavailable
        // (plain http, or permission denied).
        $handler = <<<JS
        (async () => {
            const text = {$text}
            let copied = false
            try {
                await navigator.clipboard.writeText(text)
                copied = true
            } catch (error) {
                try {
                    const field = document.createElement('textarea')
                    field.value = text
                    field.setAttribute('readonly', '')
                    field.style.cssText = 'position:fixed;opacity:0'
                    document.body.appendChild(field)
                    field.select()
                    copied = document.execCommand('copy')
                    document.body.removeChild(field)
                } catch (fallbackError) {
                    copied = false
                }
            }
            const notification = new FilamentNotification().title(copied ? 'Copied to clipboard' : 'Could not copy')
            copied
                ? notification.body(text.split('\\n').length + ' lines of details.').success().send()
                : notification.body('The browser blocked clipboard access. Allow it for this site and try again.').danger().send()
        })()
        JS;

        return Action::make($name)
            ->label($label)
            ->icon('heroicon-o-clipboard-document')
            ->color('gray')
            ->alpineClickHandler($handler);
    }
}
