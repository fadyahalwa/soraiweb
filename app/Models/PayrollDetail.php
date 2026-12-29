<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollDetail extends Model
{
    protected $table = 'payroll_details';
    public $timestamps = false;
    protected $fillable = [
        'payroll_id',
        'employee_id',
        'base_salary',
        'bonus',
        'deduction',
        'net_salary',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'base_salary' => 'decimal:2',
            'bonus' => 'decimal:2',
            'deduction' => 'decimal:2',
            'net_salary' => 'decimal:2',
        ];
    }

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class, 'payroll_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PayrollPayment::class, 'payroll_detail_id');
    }
}
