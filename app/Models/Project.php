<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $table = 'projects';
    protected $fillable = [
        'client_id',
        'contract_id',
        'service_id',
        'project_code',
        'name',
        'description',
        'start_date',
        'deadline',
        'completed_at',
        'status',
        'priority',
        'progress_percent',
        'budget',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'deadline' => 'date',
            'completed_at' => 'datetime',
            'budget' => 'decimal:2',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class, 'project_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'project_members', 'project_id', 'employee_id')
            ->withPivot(['project_role', 'assigned_at']);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ProjectRevision::class, 'project_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(ProjectFile::class, 'project_id');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(ProjectEvaluation::class, 'project_id');
    }

    public function finances(): HasMany
    {
        return $this->hasMany(ProjectFinance::class, 'project_id');
    }
}
