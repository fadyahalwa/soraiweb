<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Founder extends Model
{
    protected $table = 'founders';
    public $timestamps = false;
    protected $fillable = ['employee_id', 'founder_since', 'notes'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function ownerships(): HasMany
    {
        return $this->hasMany(FounderOwnership::class, 'founder_id');
    }

    public function capitals(): HasMany
    {
        return $this->hasMany(FounderCapital::class, 'founder_id');
    }
}
