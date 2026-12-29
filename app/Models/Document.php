<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    protected $table = 'documents';
    protected $fillable = [
        'category_id',
        'uploaded_by',
        'title',
        'document_number',
        'version',
        'summary',
        'file_path',
        'mime_type',
        'file_size',
        'related_type',
        'related_id',
        'issue_date',
        'expiry_date',
        'status',
        'access_level',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'expiry_date' => 'date',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class, 'category_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function canBeAccessedBy(string $roleName): bool
    {
        if (in_array($roleName, ['super_admin', 'founder'], true)) {
            return true;
        }
        if ($this->access_level === 'all') {
            return true;
        }
        if ($this->access_level === 'management') {
            return $roleName === 'admin';
        }
        return false;
    }
}
