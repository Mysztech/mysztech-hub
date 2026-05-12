<?php

namespace App\Console\Commands;

use App\Mail\AccountBannedNotification;
use App\Models\Company;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotifyAccountBanned extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:notify-account-banned 
                            {company : The company ID to notify}
                            {--reason= : The reason for the ban}
                            {--dry-run : Preview what emails would be sent without actually sending}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send account banned notification to company owners';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');
        $companyId = $this->argument('company');
        $reason = $this->option('reason');

        if ($isDryRun) {
            $this->warn('Running in dry-run mode. No emails will be sent.');
            $this->newLine();
        }

        $company = Company::with(['staffs.user', 'staffs.roleGroup'])->find($companyId);

        if (!$company) {
            $this->error("Company with ID '{$companyId}' not found.");
            return self::FAILURE;
        }

        $this->info("Sending account banned notification for company: {$company->name}");
        $this->newLine();

        // Get only owners with email addresses
        $owners = $company->staffs->filter(function ($staff) {
            return $staff->roleGroup?->name === 'Owner' 
                && !empty($staff->user?->email);
        });

        if ($owners->isEmpty()) {
            $this->warn("No owner staff with email addresses found for company '{$company->name}'.");
            return self::SUCCESS;
        }

        $this->line("Found {$owners->count()} owner(s) to notify.");
        $this->newLine();

        $emailsSent = 0;

        foreach ($owners as $staff) {
            $email = $staff->user->email;
            $staffName = $staff->user->name ?? 'Staff Member';

            if ($isDryRun) {
                $this->line("  [DRY-RUN] Would send email to: {$email} ({$staffName})");
            } else {
                try {
                    Mail::to($email)->queue(
                        new AccountBannedNotification($company, $reason)
                    );
                    
                    $this->line("  ✓ Email queued for: {$email} ({$staffName})");
                    $emailsSent++;
                } catch (\Exception $e) {
                    $this->error("  ✗ Failed to send email to {$email}: {$e->getMessage()}");
                    Log::error("Account banned notification failed", [
                        'company_id' => $company->id,
                        'staff_email' => $email,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        $this->newLine();
        $this->info('Summary:');
        $this->line("  Company: {$company->name}");
        
        if ($reason) {
            $this->line("  Reason: {$reason}");
        }
        
        if ($isDryRun) {
            $this->line("  Emails that would be sent: {$owners->count()} (dry-run)");
        } else {
            $this->line("  Emails queued: {$emailsSent}");
        }

        $this->newLine();
        $this->info('Account banned notification completed.');

        return self::SUCCESS;
    }
}
