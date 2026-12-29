<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProfitDistribution extends Model
{
    protected $table = 'profit_distributions';
    public $timestamps = false;
    protected $fillable = [
        'founder_id',
        'account_id',
        'transaction_id',
        'period_start',
        'period_end',
        'amount',
        'distribution_date',
        'status',
    ];

    public function founder(): BelongsTo
    {
        return $this->belongsTo(Founder::class, 'founder_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ProfitDistributionApproval::class, 'distribution_id');
    }
}
