<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = ['course_id', 'name', 'semester'];

    // Relationship: A Subject belongs to a Course
    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    // Relationship: A Subject has many Syllabus Units
    public function syllabi()
    {
        return $this->hasMany(Syllabus::class);
    }
}