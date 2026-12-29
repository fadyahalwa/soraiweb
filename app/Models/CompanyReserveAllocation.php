<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyReserveAllocation extends Model
{
    protected $table = 'company_reserve_allocations';
    const UPDATED_AT = null;
    protected $fillable = [
        'period_start',
        'period_end',
        'amount',
        'account_id',
        'transaction_id',
        'allocation_date',
        'status',
        'created_by',
        'notes',
    ];
}
