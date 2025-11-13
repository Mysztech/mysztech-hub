<?php

namespace App\Models;

use Database\Factories\DepartmentPrinterFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\DeletedModels\Models\Concerns\KeepsDeletedModels;

class DepartmentPrinter extends Model
{
    /** @use HasFactory<DepartmentPrinterFactory> */
    use HasFactory;
    use HasUlids;
    use KeepsDeletedModels;

    protected $fillable = [
        'id',
        'name',
        'categories',
        'company_id',
        'created_at',
        'updated_at'
    ];

    protected $casts = [
        'categories' => 'array',
    ];


    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
