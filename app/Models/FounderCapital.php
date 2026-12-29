<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FounderCapital extends Model
{
    protected $table = 'founder_capital';
    public $timestamps = false;
    protected $fillable = [
        'founder_id',
        'account_id',
        'transaction_id',
        'contribution_date',
        'amount',
        'contribution_type',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'contribution_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function founder(): BelongsTo
    {
        return $this->belongsTo(Founder::class, 'founder_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'account_id');
    }
}
