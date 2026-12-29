<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    protected $table = 'vendors';
    public const UPDATED_AT = null;
    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'tax_number',
    ];

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class, 'vendor_id');
    }
}
