<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyAsset extends Model
{
    protected $table = 'company_assets';
    public $timestamps = false;
    protected $fillable = [
        'name',
        'asset_type',
        'purchase_date',
        'purchase_cost',
        'current_value',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'purchase_cost' => 'decimal:2',
            'current_value' => 'decimal:2',
        ];
    }
}
