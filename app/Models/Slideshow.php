<?php

namespace App\Models;

use Database\Factories\SlideshowFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class Slideshow extends Model
{
    /** @use HasFactory<SlideshowFactory> */
    use HasFactory, HasUlids;
    use KeepsDeletedModels;
    
    protected $fillable = [
        'id',
        'outlet_id',
        'title',
        'description',
        'greetings',
        'feedback_description',
        'promotion_link',
        'qr_payment_path',
        // 'qr_payment_url',
        // 'download_urls',
        'images',
        'image_names',
        'created_at',
        'updated_at'
    ];

    protected function casts(): array
    {
        return [
            'images' => 'array',
            'image_names' => 'array',
        ];
    }

    protected $appends = [
        'download_urls',
        'qr_payment_url',
    ];

    // Relationships
    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    // Mutators
    public function getDownloadUrlsAttribute()
    {
        return count($this->images) > 0 ? array_map(fn($image) => Storage::disk('slideshow')->url($image), $this->images) : [];
    }

    public function getQrPaymentUrlAttribute()
    {
        return $this->qr_payment_path ? Storage::disk('slideshow')->url($this->qr_payment_path) : null;
    }
}
