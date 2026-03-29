# Laravel API Instructions: Debug Report Endpoint

## Overview

Implement a debug report endpoint that receives app logs and metadata from the MTS mobile application for troubleshooting purposes.

---

## 1. Database Migration

Create a migration for the `debug_reports` table:

```bash
php artisan make:migration create_debug_reports_table
```

**Migration file content:**

```php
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
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('user_name')->nullable();
            $table->string('device_id')->nullable()->index();
            $table->foreignId('outlet_id')->nullable()->constrained('outlets')->onDelete('set null');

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
            $table->foreignId('assigned_to')->nullable()->constrained('users')->onDelete('set null');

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
```

Run the migration:

```bash
php artisan migrate
```

---

## 2. Create Model

Create the DebugReport model:

```bash
php artisan make:model DebugReport
```

**Model file: `app/Models/DebugReport.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class DebugReport extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'user_name',
        'device_id',
        'outlet_id',
        'issue_description',
        'status',
        'app_version',
        'platform',
        'platform_version',
        'started_at',
        'ended_at',
        'log_count',
        'log_file_path',
        'log_file_size',
        'metadata',
        'admin_notes',
        'assigned_to',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'log_count' => 'integer',
        'log_file_size' => 'integer',
        'metadata' => 'array',
    ];

    /**
     * Relationships
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Accessors
     */
    public function getLogFileUrlAttribute(): ?string
    {
        if (!$this->log_file_path) {
            return null;
        }

        return Storage::url($this->log_file_path);
    }

    public function getLogFileSizeHumanAttribute(): string
    {
        if (!$this->log_file_size) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $size = $this->log_file_size;

        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }

        return round($size, 2) . ' ' . $units[$i];
    }

    /**
     * Scopes
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeInvestigating($query)
    {
        return $query->where('status', 'investigating');
    }

    public function scopeResolved($query)
    {
        return $query->where('status', 'resolved');
    }

    public function scopeForOutlet($query, $outletId)
    {
        return $query->where('outlet_id', $outletId);
    }

    public function scopeForDevice($query, $deviceId)
    {
        return $query->where('device_id', $deviceId);
    }
}
```

---

## 3. Create Request Validation

Create a form request for validation:

```bash
php artisan make:request StoreDebugReportRequest
```

**Request file: `app/Http/Requests/StoreDebugReportRequest.php`**

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDebugReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Allow if user is authenticated (already handled by middleware)
        return true;
    }

    public function rules(): array
    {
        return [
            'report_data' => 'required|json',
            'log_file' => 'required|file|mimes:txt,log|max:10240', // Max 10MB
        ];
    }

    public function messages(): array
    {
        return [
            'report_data.required' => 'Report data is required',
            'report_data.json' => 'Report data must be valid JSON',
            'log_file.required' => 'Log file is required',
            'log_file.file' => 'Log file must be a valid file',
            'log_file.mimes' => 'Log file must be a text or log file',
            'log_file.max' => 'Log file must not exceed 10MB',
        ];
    }

    /**
     * Get the decoded report data
     */
    public function getReportData(): array
    {
        return json_decode($this->input('report_data'), true) ?? [];
    }
}
```

---

## 4. Create Controller

Create the controller:

```bash
php artisan make:controller Api/V2/DebugReportController
```

**Controller file: `app/Http/Controllers/Api/V2/DebugReportController.php`**

```php
<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDebugReportRequest;
use App\Models\DebugReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DebugReportController extends Controller
{
    /**
     * Store a new debug report from mobile app
     */
    public function store(StoreDebugReportRequest $request): JsonResponse
    {
        try {
            $reportData = $request->getReportData();

            // Store the log file
            $logFile = $request->file('log_file');
            $fileName = $this->generateUniqueFileName($reportData);
            $filePath = $logFile->storeAs('debug-reports', $fileName, 'private');

            // Create the debug report record
            $debugReport = DebugReport::create([
                'user_id' => $reportData['user_id'] ?? Auth::id(),
                'user_name' => $reportData['user_name'] ?? Auth::user()?->name,
                'device_id' => $reportData['device_id'] ?? null,
                'outlet_id' => $reportData['outlet_id'] ?? null,
                'issue_description' => $reportData['issue_description'],
                'app_version' => $reportData['app_version'] ?? null,
                'platform' => $reportData['platform'] ?? null,
                'platform_version' => $reportData['platform_version'] ?? null,
                'started_at' => $reportData['started_at'] ?? null,
                'ended_at' => $reportData['ended_at'] ?? null,
                'log_count' => $reportData['log_count'] ?? 0,
                'log_file_path' => $filePath,
                'log_file_size' => $logFile->getSize(),
                'status' => 'pending',
                'metadata' => $this->extractMetadata($reportData),
            ]);

            // Log the report submission for admin notification
            Log::channel('debug_reports')->info('New debug report submitted', [
                'report_id' => $debugReport->id,
                'user_id' => $debugReport->user_id,
                'device_id' => $debugReport->device_id,
                'outlet_id' => $debugReport->outlet_id,
            ]);

            // Optional: Trigger notification to admin/dev team
            // You can implement this using Laravel Notifications or Filament Notifications

            return response()->json([
                'success' => true,
                'message' => 'Debug report submitted successfully',
                'data' => [
                    'report_id' => $debugReport->id,
                    'status' => $debugReport->status,
                ],
            ], 201);
        } catch (\Exception $e) {
            Log::error('Failed to store debug report', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to submit debug report. Please try again.',
            ], 500);
        }
    }

    /**
     * Generate unique file name for log file
     */
    private function generateUniqueFileName(array $reportData): string
    {
        $timestamp = now()->format('Y-m-d_His');
        $deviceId = $reportData['device_id'] ?? 'unknown';
        $userId = $reportData['user_id'] ?? 'guest';

        return sprintf(
            'debug_%s_device_%s_user_%s.txt',
            $timestamp,
            $deviceId,
            $userId
        );
    }

    /**
     * Extract additional metadata from report data
     */
    private function extractMetadata(array $reportData): array
    {
        // Extract any additional fields not mapped to columns
        $excludedKeys = [
            'issue_description', 'user_id', 'user_name', 'device_id',
            'outlet_id', 'app_version', 'platform', 'platform_version',
            'started_at', 'ended_at', 'log_count'
        ];

        $metadata = [];
        foreach ($reportData as $key => $value) {
            if (!in_array($key, $excludedKeys)) {
                $metadata[$key] = $value;
            }
        }

        return $metadata;
    }
}
```

---

## 5. Add API Routes

**File: `routes/api_v2.php`** (or wherever your v2 API routes are defined)

```php
use App\Http\Controllers\Api\V2\DebugReportController;

// Mobile app endpoint - submit debug report
Route::post('/debug-reports', [DebugReportController::class, 'store']);
```

**Note:** Admin management endpoints are handled through Filament (see section 6 below), not through API routes.

---

## 6. Create Filament Resource for Admin Management

Filament will be used to manage debug reports in the admin panel.

### Create the Filament Resource:

```bash
php artisan make:filament-resource DebugReport --generate
```

### Update the Generated Resource

**File: `app/Filament/Resources/DebugReportResource.php`**

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DebugReportResource\Pages;
use App\Models\DebugReport;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class DebugReportResource extends Resource
{
    protected static ?string $model = DebugReport::class;

    protected static ?string $navigationIcon = 'heroicon-o-bug-ant';

    protected static ?string $navigationLabel = 'Debug Reports';

    protected static ?string $navigationGroup = 'Support';

    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Report Information')
                    ->schema([
                        Forms\Components\TextInput::make('user_name')
                            ->label('User Name')
                            ->disabled(),
                        Forms\Components\Select::make('user_id')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->disabled(),
                        Forms\Components\Select::make('outlet_id')
                            ->relationship('outlet', 'name')
                            ->searchable()
                            ->preload()
                            ->disabled(),
                        Forms\Components\TextInput::make('device_id')
                            ->label('Device ID')
                            ->disabled(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Issue Details')
                    ->schema([
                        Forms\Components\Textarea::make('issue_description')
                            ->label('Issue Description')
                            ->rows(4)
                            ->disabled(),
                        Forms\Components\Select::make('status')
                            ->options([
                                'pending' => 'Pending',
                                'investigating' => 'Investigating',
                                'resolved' => 'Resolved',
                            ])
                            ->required()
                            ->default('pending'),
                    ]),

                Forms\Components\Section::make('Technical Information')
                    ->schema([
                        Forms\Components\TextInput::make('app_version')
                            ->label('App Version')
                            ->disabled(),
                        Forms\Components\TextInput::make('platform')
                            ->disabled(),
                        Forms\Components\TextInput::make('platform_version')
                            ->label('Platform Version')
                            ->disabled(),
                        Forms\Components\TextInput::make('log_count')
                            ->label('Log Count')
                            ->numeric()
                            ->disabled(),
                    ])
                    ->columns(2)
                    ->collapsed(),

                Forms\Components\Section::make('Timing')
                    ->schema([
                        Forms\Components\DateTimePicker::make('started_at')
                            ->label('Recording Started')
                            ->disabled(),
                        Forms\Components\DateTimePicker::make('ended_at')
                            ->label('Recording Ended')
                            ->disabled(),
                    ])
                    ->columns(2)
                    ->collapsed(),

                Forms\Components\Section::make('Admin Actions')
                    ->schema([
                        Forms\Components\Select::make('assigned_to')
                            ->label('Assigned To')
                            ->relationship('assignedAdmin', 'name')
                            ->searchable()
                            ->preload()
                            ->placeholder('Select admin'),
                        Forms\Components\Textarea::make('admin_notes')
                            ->label('Admin Notes')
                            ->rows(3)
                            ->placeholder('Add notes about investigation or resolution...'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'warning' => 'pending',
                        'primary' => 'investigating',
                        'success' => 'resolved',
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('user_name')
                    ->label('User')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('outlet.name')
                    ->label('Outlet')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('device_id')
                    ->label('Device')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('platform')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'android' => 'success',
                        'ios' => 'info',
                        'macos' => 'gray',
                        default => 'warning',
                    })
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('app_version')
                    ->label('Version')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('log_count')
                    ->label('Logs')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('assignedAdmin.name')
                    ->label('Assigned To')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Submitted')
                    ->dateTime('M d, Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'investigating' => 'Investigating',
                        'resolved' => 'Resolved',
                    ]),

                Tables\Filters\SelectFilter::make('platform')
                    ->options([
                        'android' => 'Android',
                        'ios' => 'iOS',
                        'macos' => 'macOS',
                    ]),

                Tables\Filters\SelectFilter::make('outlet_id')
                    ->relationship('outlet', 'name')
                    ->searchable()
                    ->preload()
                    ->label('Outlet'),

                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')
                            ->label('From'),
                        Forms\Components\DatePicker::make('created_until')
                            ->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('download')
                    ->label('Download Log')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('primary')
                    ->action(function (DebugReport $record) {
                        if (!$record->log_file_path || !Storage::disk('private')->exists($record->log_file_path)) {
                            Notification::make()
                                ->title('Log file not found')
                                ->danger()
                                ->send();
                            return;
                        }

                        return Storage::disk('private')->download(
                            $record->log_file_path,
                            'debug_report_' . $record->id . '.txt'
                        );
                    }),

                Tables\Actions\Action::make('view_log')
                    ->label('View Log')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->modalHeading('Debug Log Contents')
                    ->modalContent(function (DebugReport $record) {
                        if (!$record->log_file_path || !Storage::disk('private')->exists($record->log_file_path)) {
                            return view('filament.debug-report.no-log');
                        }

                        $logContents = Storage::disk('private')->get($record->log_file_path);
                        return view('filament.debug-report.log-viewer', ['log' => $logContents]);
                    })
                    ->modalWidth('7xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),

                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('mark_as_investigating')
                        ->label('Mark as Investigating')
                        ->icon('heroicon-o-magnifying-glass')
                        ->color('primary')
                        ->action(function ($records) {
                            $records->each->update(['status' => 'investigating']);
                        }),

                    Tables\Actions\BulkAction::make('mark_as_resolved')
                        ->label('Mark as Resolved')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(function ($records) {
                            $records->each->update(['status' => 'resolved']);
                        }),

                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDebugReports::route('/'),
            'create' => Pages\CreateDebugReport::route('/create'),
            'edit' => Pages\EditDebugReport::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('status', 'pending')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::getNavigationBadge() > 0 ? 'warning' : 'success';
    }
}
```

### Create Blade Views for Log Viewing

**File: `resources/views/filament/debug-report/log-viewer.blade.php`**

```blade
<div class="p-4">
    <div class="bg-gray-900 text-green-400 p-4 rounded-lg font-mono text-sm overflow-x-auto max-h-96 overflow-y-auto">
        <pre>{{ $log }}</pre>
    </div>
</div>
```

**File: `resources/views/filament/debug-report/no-log.blade.php`**

```blade
<div class="p-8 text-center">
    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
    </svg>
    <h3 class="mt-2 text-sm font-medium text-gray-900">No log file available</h3>
    <p class="mt-1 text-sm text-gray-500">The log file could not be found or has been deleted.</p>
</div>
```

### Update Resource Pages (Optional Customization)

**File: `app/Filament/Resources/DebugReportResource/Pages/ListDebugReports.php`**

```php
<?php

namespace App\Filament\Resources\DebugReportResource\Pages;

use App\Filament\Resources\DebugReportResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDebugReports extends ListRecords
{
    protected static string $resource = DebugReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No create action - reports come from mobile app
        ];
    }

    public function getTitle(): string
    {
        return 'Debug Reports';
    }
}
```

**File: `app/Filament/Resources/DebugReportResource/Pages/EditDebugReport.php`**

```php
<?php

namespace App\Filament\Resources\DebugReportResource\Pages;

use App\Filament\Resources\DebugReportResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditDebugReport extends EditRecord
{
    protected static string $resource = DebugReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Debug report updated')
            ->body('The debug report has been updated successfully.');
    }
}
```

---

## 7. Configure Logging Channel (Optional)

**File: `config/logging.php`**

Add a dedicated channel for debug reports:

```php
'channels' => [
    // ... existing channels

    'debug_reports' => [
        'driver' => 'daily',
        'path' => storage_path('logs/debug-reports.log'),
        'level' => 'info',
        'days' => 30,
    ],
],
```

---

## 8. Configure File Storage

**File: `config/filesystems.php`**

Ensure you have a private disk configured:

```php
'disks' => [
    // ... existing disks

    'private' => [
        'driver' => 'local',
        'root' => storage_path('app/private'),
        'visibility' => 'private',
    ],
],
```

---

## 9. Create Seeder (Optional - for testing)

```bash
php artisan make:seeder DebugReportSeeder
```

```php
<?php

namespace Database\Seeders;

use App\Models\DebugReport;
use Illuminate\Database\Seeder;

class DebugReportSeeder extends Seeder
{
    public function run(): void
    {
        DebugReport::create([
            'user_id' => 1,
            'user_name' => 'Test User',
            'device_id' => 'TEST-DEVICE-001',
            'outlet_id' => 1,
            'issue_description' => 'App crashes when trying to sync receipts',
            'app_version' => '1.0.0+135',
            'platform' => 'android',
            'platform_version' => 'Android 14',
            'started_at' => now()->subMinutes(10),
            'ended_at' => now(),
            'log_count' => 245,
            'status' => 'pending',
        ]);
    }
}
```

---

## 10. Testing the API

### Using cURL:

```bash
curl -X POST https://your-api.com/api/v2/debug-reports \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "X-Authorization: YOUR_API_KEY" \
  -F 'report_data={"issue_description":"Test issue","device_id":"TEST001","user_id":1,"user_name":"John Doe","app_version":"1.0.0","platform":"android","platform_version":"Android 14","log_count":100}' \
  -F 'log_file=@/path/to/debug_log.txt'
```

### Expected Response:

```json
{
  "success": true,
  "message": "Debug report submitted successfully",
  "data": {
    "report_id": 1,
    "status": "pending"
  }
}
```

---

## 11. Additional Recommendations

### 1. Add Filament Notifications

Send notifications to admins when new debug reports arrive. In your Filament resource:

```php
use Filament\Notifications\Notification;
use Filament\Notifications\Actions\Action;

// In the controller's store method, after creating the report:
Notification::make()
    ->title('New Debug Report')
    ->body("Report #{$debugReport->id} from {$debugReport->user_name}")
    ->icon('heroicon-o-bug-ant')
    ->iconColor('warning')
    ->actions([
        Action::make('view')
            ->button()
            ->url(DebugReportResource::getUrl('edit', ['record' => $debugReport])),
    ])
    ->sendToDatabase(\App\Models\User::where('is_admin', true)->get());
```

### 2. Add Queue Processing

For large log files, consider queuing the file storage:

```bash
php artisan make:job ProcessDebugReport
```

### 3. Add Cleanup Command

Create a command to clean up old debug reports:

```bash
php artisan make:command CleanupOldDebugReports
```

**Command example:**

```php
$debugReports = DebugReport::where('created_at', '<', now()->subMonths(3))
    ->where('status', 'resolved')
    ->get();

foreach ($debugReports as $report) {
    if ($report->log_file_path) {
        Storage::disk('private')->delete($report->log_file_path);
    }
    $report->forceDelete();
}
```

Schedule it in `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    $schedule->command('debug-reports:cleanup')->monthly();
}
```

---

## Summary

This implementation provides:

- ✅ Database table to store debug report metadata
- ✅ Secure log file storage with private disk
- ✅ API v2 endpoint to receive reports from mobile app (`POST /api/v2/debug-reports`)
- ✅ Form request validation and error handling
- ✅ Filament resource for complete admin management (view, edit, download, filter)
- ✅ Custom actions for viewing and downloading log files
- ✅ Status management workflow (pending → investigating → resolved)
- ✅ Bulk actions for efficient report handling
- ✅ Navigation badge showing pending reports count
- ✅ Proper relationships and database indexes
- ✅ Soft deletes for archiving
- ✅ Logging and monitoring capabilities

The mobile app is configured to send debug reports to `POST /api/v2/debug-reports` with the required data structure. All admin operations are managed through the Filament admin panel.
