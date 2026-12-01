<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Resource extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'institution_id',
        'department_id',
        'title',
        'course_code',
        'type',
        'level',
        'description',
        'file_url',
        'file_public_id',
        'download_count',
        'status',
    ];

    /**
     * Get the user who uploaded the resource.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the institution this resource belongs to.
     */
    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * Get the department this resource belongs to.
     */
    public function department()
    {
        return $this->belongsTo(Department::class);
    }
}
