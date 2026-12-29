<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfitDistributionApproval extends Model
{
    protected $table = 'profit_distribution_approvals';
    const UPDATED_AT = null;
    protected $fillable = ['distribution_id', 'founder_id', 'status', 'notes', 'approved_at'];

    public function founder(): BelongsTo
    {
        return $this->belongsTo(Founder::class, 'founder_id');
    }
}
