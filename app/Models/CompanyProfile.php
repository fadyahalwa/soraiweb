<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyProfile extends Model
{
    protected $table = 'company_profile';
    public const CREATED_AT = null;
    protected $fillable = [
        'legal_name',
        'brand_name',
        'tagline',
        'email',
        'phone',
        'website',
        'tax_number',
        'address',
        'logo_path',
    ];
}
