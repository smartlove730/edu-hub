<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $fillable = ['university_id', 'name', 'duration'];

    // Relationship: A Course belongs to a University
    public function university()
    {
        return $this->belongsTo(University::class);
    }

    // Relationship: A Course has many Subjects
    public function subjects()
    {
        return $this->hasMany(Subject::class);
    }
}