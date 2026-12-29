<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FounderOwnership extends Model
{
    protected $table = 'founder_ownership';
    public $timestamps = false;
    protected $fillable = ['founder_id', 'ownership_percent', 'effective_from', 'effective_until', 'notes'];

    public function founder(): BelongsTo
    {
        return $this->belongsTo(Founder::class, 'founder_id');
    }
}
