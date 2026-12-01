<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use HasFactory;

    protected $fillable = [
        'faculty_id',
        'name',
        'slug',
        'code',
        'is_active',
    ];

    public function faculty()
    {
        return $this->belongsTo(Faculty::class);
    }

    // Added relationship for resources
    public function resources()
    {
        return $this->hasMany(Resource::class);
    }
}
