<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Communication extends Model
{
    protected $table = 'communications';
    public $timestamps = false;
    protected $fillable = [
        'client_id',
        'client_contact_id',
        'user_id',
        'channel',
        'direction',
        'subject',
        'summary',
        'communicated_at',
        'follow_up_at',
    ];

    protected function casts(): array
    {
        return [
            'communicated_at' => 'datetime',
            'follow_up_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(ClientContact::class, 'client_contact_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
