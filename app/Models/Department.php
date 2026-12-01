<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name_th',
        'name_en',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public const ADMINISTRATOR_CODE = 'Administrator';

    /** Department lists always show Administrator first, then the rest by code. */
    public function scopeOrdered($query)
    {
        return $query->orderByRaw('CASE WHEN code = ? THEN 0 ELSE 1 END', [self::ADMINISTRATOR_CODE])->orderBy('code');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
