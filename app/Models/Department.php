<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $table = 'departments';
    public $timestamps = false;
    protected $fillable = ['name', 'description'];

    public function positions(): HasMany
    {
        return $this->hasMany(Position::class, 'department_id');
    }
}
