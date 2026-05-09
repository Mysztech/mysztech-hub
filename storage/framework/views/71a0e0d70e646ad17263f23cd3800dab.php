## Filament Mail

A complete email management UI for Filament, built on top of ___SINGLE_BACKTICK___jeffersongoncalves/laravel-mail___SINGLE_BACKTICK___. Provides mail logs with preview, database templates with multi-locale editing, delivery tracking, analytics dashboard, and suppression management.

### Key Features

- **Mail Logs**: Browse, search, view sent emails with HTML preview, resend, retry
- **Mail Templates**: Database-driven templates with multi-locale support via ___SINGLE_BACKTICK___spatie/laravel-translatable___SINGLE_BACKTICK___
- **Swappable Template Editor**: ___SINGLE_BACKTICK___rich_editor___SINGLE_BACKTICK___ (default) or ___SINGLE_BACKTICK___unlayer___SINGLE_BACKTICK___ (visual drag-and-drop)
- **MailNotification**: Send template-based notifications with variable binding
- **Delivery Tracking**: Events from 5 providers (delivered, bounced, opened, clicked, complained)
- **Analytics Dashboard**: Stats, daily charts, delivery rate
- **Suppression Management**: Hard bounces, complaints, manual suppressions

### Template Editor (Swappable)

The template editor is configurable via ___SINGLE_BACKTICK___config('filament-mail.template_editor.driver')___SINGLE_BACKTICK___:


<code-snippet name="Configure template editor" lang="php">
// .env
FILAMENT_MAIL_EDITOR=rich_editor  // or 'unlayer'
UNLAYER_PROJECT_ID=your-project-id  // optional, for Unlayer

// config/filament-mail.php
'template_editor' => [
    'driver' => env('FILAMENT_MAIL_EDITOR', 'rich_editor'),
    'unlayer_project_id' => env('UNLAYER_PROJECT_ID'),
    'merge_tags' => [],
],
</code-snippet>


### Sending Template-Based Notifications


<code-snippet name="MailNotification usage" lang="php">
use JeffersonGoncalves\FilamentMail\Notifications\MailNotification;

// Simple notification
$user->notify(new MailNotification(
    templateKey: 'auth.welcome',
    variables: ['name' => $user->name, 'login_url' => route('login')],
));

// With locale, cc, and attachments
$user->notify(new MailNotification(
    templateKey: 'transactional.invoice',
    variables: ['invoice_number' => $invoice->number, 'total' => $invoice->total],
    metadata: [
        'locale' => 'pt_BR',
        'cc' => ['finance@company.com'],
        'attachments' => [storage_path("invoices/{$invoice->number}.pdf")],
    ],
));

// Without notifiable (via Notification facade)
use Illuminate\Support\Facades\Notification;
Notification::route('mail', $email)->notify(
    new MailNotification('auth.reset-password', ['url' => $resetUrl])
);
</code-snippet>


### HasMailTemplate Trait (for Mailables)


<code-snippet name="HasMailTemplate trait" lang="php">
use JeffersonGoncalves\FilamentMail\Traits\HasMailTemplate;
use Illuminate\Mail\Mailable;

class WelcomeMail extends Mailable
{
    use HasMailTemplate;

    public function __construct(User $user)
    {
        $this->templateKey = 'auth.welcome';
        $this->templateVariables = ['name' => $user->name];
    }

    public function build(): static
    {
        return $this->buildContent();
    }
}
</code-snippet>


### Plugin Registration


<code-snippet name="Register plugin in Filament panel" lang="php">
use JeffersonGoncalves\FilamentMail\FilamentMailPlugin;
use LaraZeus\SpatieTranslatable\SpatieTranslatablePlugin;

public function panel(Panel $panel): Panel
{
    return $panel->plugins([
        FilamentMailPlugin::make()
            ->navigationGroup('Email')
            ->dashboard()
            ->tenantScoping(),
        SpatieTranslatablePlugin::make()
            ->defaultLocales(['en', 'pt_BR']),
    ]);
}
</code-snippet>


### Best Practices

- Always use ___SINGLE_BACKTICK___MailNotification___SINGLE_BACKTICK___ for template-based emails instead of raw ___SINGLE_BACKTICK___Mail::send()___SINGLE_BACKTICK___
- Use merge tags (___SINGLE_BACKTICK___{{ variable }}___SINGLE_BACKTICK___) in templates for dynamic content
- Set ___SINGLE_BACKTICK___FILAMENT_MAIL_EDITOR=unlayer___SINGLE_BACKTICK___ for visual email design, ___SINGLE_BACKTICK___rich_editor___SINGLE_BACKTICK___ for simple HTML
- Publish the migration for ___SINGLE_BACKTICK___body_design___SINGLE_BACKTICK___ column when using Unlayer: ___SINGLE_BACKTICK___php artisan vendor:publish --tag="filament-mail-migrations"___SINGLE_BACKTICK___
<?php /**PATH D:\Git Projects\mts-pos-system-v2\storage\framework\views/8e3673a8c3d18be564c8bcb19f8ef1d1.blade.php ENDPATH**/ ?>