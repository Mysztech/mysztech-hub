<?php

namespace App\Console\Commands;

use App\Mail\AccessControlExpiryNotification;
use App\Mail\AccountBannedNotification;
use App\Models\AccessControl;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CheckAccessControlExpiry extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:check-access-control-expiry 
                            {--dry-run : Preview what emails would be sent without actually sending}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check for access control expiration and send email notifications to company staff';

    /**
     * The notification thresholds in days (14, 7, 3, 2, 1 days before expiry).
     */
    protected array $notificationDays = [14, 7, 3, 2, 1];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');

        if ($isDryRun) {
            $this->warn('Running in dry-run mode. No emails will be sent.');
            $this->newLine();
        }

        $this->info('Checking access control expiration for days: ' . implode(', ', $this->notificationDays));
        $this->newLine();

        $today = Carbon::today();
        $totalEmailsSent = 0;
        $companiesNotified = 0;

        foreach ($this->notificationDays as $days) {
            $targetDate = $today->copy()->addDays($days);
            
            $this->info("Checking for access controls expiring on {$targetDate->format('Y-m-d')} ({$days} days from now)...");

            $expiringAccessControls = AccessControl::with(['company.staffs.user', 'company.staffs.roleGroup'])
                ->where('is_active', true)
                ->whereDate('end_date', $targetDate)
                ->get();

            if ($expiringAccessControls->isEmpty()) {
                $this->line("  No access controls expiring in {$days} days.");
                continue;
            }

            $this->line("  Found {$expiringAccessControls->count()} access control(s) expiring in {$days} days.");

            foreach ($expiringAccessControls as $accessControl) {
                $company = $accessControl->company;
                
                if (!$company) {
                    $this->warn("  Skipping access control ID {$accessControl->id}: Company not found.");
                    continue;
                }

                $staffWithEmail = $company->staffs->filter(function ($staff) {
                    // Only include staff with "Owner" role group and valid email
                    return $staff->roleGroup?->name === 'Owner' 
                        && !empty($staff->user?->email);
                });

                if ($staffWithEmail->isEmpty()) {
                    $this->warn("  Company '{$company->name}': No owner staff with email addresses found.");
                    continue;
                }

                $this->info("  Company: {$company->name}");
                $this->line("    - Expiry date: {$accessControl->end_date->format('Y-m-d')}");
                $this->line("    - Owners to notify: {$staffWithEmail->count()}");

                foreach ($staffWithEmail as $staff) {
                    $email = $staff->user->email;
                    $staffName = $staff->user->name ?? 'Staff Member';

                    if ($isDryRun) {
                        $this->line("    [DRY-RUN] Would send email to: {$email} ({$staffName})");
                    } else {
                        try {
                            Mail::to($email)->queue(
                                new AccessControlExpiryNotification($company, $accessControl, $days)
                            );
                            
                            $this->line("    ✓ Email queued for: {$email} ({$staffName})");
                            $totalEmailsSent++;
                        } catch (\Exception $e) {
                            $this->error("    ✗ Failed to send email to {$email}: {$e->getMessage()}");
                            Log::error("Access control expiry notification failed", [
                                'company_id' => $company->id,
                                'staff_email' => $email,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }
                }

                $companiesNotified++;
            }

            $this->newLine();
        }

        $this->newLine();
        $this->info('Summary:');
        $this->line("  Companies notified: {$companiesNotified}");
        
        if ($isDryRun) {
            $this->line("  Emails that would be sent: {$totalEmailsSent} (dry-run)");
        } else {
            $this->line("  Emails queued: {$totalEmailsSent}");
        }

        $this->newLine();
        $this->info('Access control expiry check completed.');

        // Check for expired access controls and ban them
        $this->processExpiredAccessControls($isDryRun);

        return self::SUCCESS;
    }

    /**
     * Process expired access controls - ban and send notification.
     */
    protected function processExpiredAccessControls(bool $isDryRun): void
    {
        $this->newLine();
        $this->info('=== Checking for expired access controls ===');
        $this->newLine();

        $today = Carbon::today();

        // Get expired access controls that need to be banned or need ban email sent
        $expiredAccessControls = AccessControl::with(['company.staffs.user', 'company.staffs.roleGroup'])
            ->where('is_active', true)
            ->whereDate('end_date', '<', $today)
            ->where(function ($query) {
                $query->where('is_banned', false)
                    ->orWhere(function ($q) {
                        $q->where('is_banned', true)
                            ->where('is_ban_email_sent', false);
                    });
            })
            ->get();

        if ($expiredAccessControls->isEmpty()) {
            $this->line('No expired access controls requiring action.');
            return;
        }

        $this->line("Found {$expiredAccessControls->count()} expired access control(s) requiring action.");
        $this->newLine();

        $bannedCount = 0;
        $emailsSent = 0;

        foreach ($expiredAccessControls as $accessControl) {
            $company = $accessControl->company;

            if (!$company) {
                $this->warn("Skipping access control ID {$accessControl->id}: Company not found.");
                continue;
            }

            $this->info("Company: {$company->name}");
            $this->line("  - Expired on: {$accessControl->end_date->format('Y-m-d')}");
            $this->line("  - Currently banned: " . ($accessControl->is_banned ? 'Yes' : 'No'));
            $this->line("  - Ban email sent: " . ($accessControl->is_ban_email_sent ? 'Yes' : 'No'));

            // Get owners with email
            $owners = $company->staffs->filter(function ($staff) {
                return $staff->roleGroup?->name === 'Owner'
                    && !empty($staff->user?->email);
            });

            // Ban the access control if not already banned
            if (!$accessControl->is_banned) {
                if ($isDryRun) {
                    $this->line("  [DRY-RUN] Would ban access control");
                } else {
                    $accessControl->update([
                        'is_banned' => true,
                        'is_active' => false,
                    ]);
                    $this->line("  ✓ Access control banned");
                    $bannedCount++;
                }
            }

            // Send ban email if not already sent
            if (!$accessControl->is_ban_email_sent) {
                if ($owners->isEmpty()) {
                    $this->warn("  No owner staff with email addresses found.");
                    continue;
                }

                $this->line("  - Owners to notify: {$owners->count()}");

                foreach ($owners as $staff) {
                    $email = $staff->user->email;
                    $staffName = $staff->user->name ?? 'Staff Member';

                    if ($isDryRun) {
                        $this->line("    [DRY-RUN] Would send ban email to: {$email} ({$staffName})");
                    } else {
                        try {
                            Mail::to($email)->queue(
                                new AccountBannedNotification($company, 'Your subscription has expired.')
                            );

                            $this->line("    ✓ Ban email queued for: {$email} ({$staffName})");
                            $emailsSent++;
                        } catch (\Exception $e) {
                            $this->error("    ✗ Failed to send ban email to {$email}: {$e->getMessage()}");
                            Log::error("Account banned notification failed", [
                                'company_id' => $company->id,
                                'staff_email' => $email,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }
                }

                // Mark email as sent
                if (!$isDryRun) {
                    $accessControl->update(['is_ban_email_sent' => true]);
                }
            }

            $this->newLine();
        }

        $this->info('Expired Access Controls Summary:');
        if ($isDryRun) {
            $this->line("  Access controls that would be banned: {$expiredAccessControls->where('is_banned', false)->count()}");
            $this->line("  Ban emails that would be sent: (dry-run)");
        } else {
            $this->line("  Access controls banned: {$bannedCount}");
            $this->line("  Ban emails queued: {$emailsSent}");
        }
    }
}
