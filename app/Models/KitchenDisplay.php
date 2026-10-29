<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class KitchenDisplay extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = [
        'outlet_id', 'pos_device_id', 'paired_by_user_id', 'device_id', 'name', 'host', 'port',
        'department_ids', 'pairing_status', 'pairing_nonce_hash', 'pairing_code_hash',
        'pairing_expires_at', 'paired_at', 'last_seen_at', 'is_enabled', 'capabilities',
    ];

    protected $hidden = ['pairing_nonce_hash', 'pairing_code_hash'];

    protected function casts(): array
    {
        return [
            'department_ids' => 'array',
            'capabilities' => 'array',
            'is_enabled' => 'boolean',
            'pairing_expires_at' => 'datetime',
            'paired_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function outlet(): BelongsTo { return $this->belongsTo(Outlet::class); }
    public function posDevice(): BelongsTo { return $this->belongsTo(PosDevice::class); }
    public function pairedBy(): BelongsTo { return $this->belongsTo(User::class, 'paired_by_user_id'); }
    public function tokens(): HasMany { return $this->hasMany(KitchenDisplayToken::class); }

    public function deletePermanently(): void
    {
        DB::transaction(function (): void {
            DB::table('kitchen_ticket_events')->whereIn('kitchen_ticket_id', function ($query): void {
                $query->select('id')->from('kitchen_tickets')->where('kitchen_display_id', $this->id);
            })->delete();
            DB::table('kitchen_tickets')->where('kitchen_display_id', $this->id)->delete();

            $this->tokens()->each(fn (KitchenDisplayToken $token) => $token->personalAccessToken?->delete());
            $this->tokens()->delete();
            $this->delete();
        });
    }
}
