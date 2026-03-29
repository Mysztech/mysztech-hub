<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('debug_reports', function (Blueprint $table) {
            $table->id();

            // User and device information
            $table->foreignUlid('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('user_name')->nullable();
            $table->string('device_id')->nullable()->index();
            $table->foreignUlid('outlet_id')->nullable()->constrained('outlets')->onDelete('set null');

            // Issue details
            $table->text('issue_description');
            $table->string('status')->default('pending'); // pending, investigating, resolved

            // App information
            $table->string('app_version')->nullable();
            $table->string('platform')->nullable(); // android, ios, macos
            $table->text('platform_version')->nullable();

            // Timing information
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->integer('log_count')->default(0);

            // Log file storage
            $table->string('log_file_path')->nullable();
            $table->integer('log_file_size')->nullable(); // in bytes

            // Metadata
            $table->json('metadata')->nullable(); // For any additional data

            // Admin notes
            $table->text('admin_notes')->nullable();
            $table->foreignUlid('assigned_to')->nullable()->constrained('users')->onDelete('set null');

            $table->timestamps();
            $table->softDeletes(); // For archiving old reports

            // Indexes for common queries
            $table->index('status');
            $table->index('created_at');
            $table->index(['outlet_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('debug_reports');
    }
};
