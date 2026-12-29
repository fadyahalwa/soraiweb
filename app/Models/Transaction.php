<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $table = 'transactions';
    const UPDATED_AT = null;
    protected $fillable = [
        'account_id',
        'category_id',
        'created_by',
        'transaction_date',
        'transaction_type',
        'amount',
        'description',
        'reference_number',
        'counter_account_id',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'account_id');
    }

    public function counterAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'counter_account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TransactionCategory::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
