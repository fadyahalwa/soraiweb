<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectRevision extends Model
{
    protected $table = 'project_revisions';
    public $timestamps = false;
    protected $fillable = [
        'project_id',
        'requested_by_client_contact_id',
        'handled_by_employee_id',
        'revision_number',
        'description',
        'status',
        'requested_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function requestedByContact(): BelongsTo
    {
        return $this->belongsTo(ClientContact::class, 'requested_by_client_contact_id');
    }

    public function handledByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'handled_by_employee_id');
    }
}
