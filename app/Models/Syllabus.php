<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Syllabus extends Model
{
    use HasFactory;

    // Explicitly telling Laravel the table name since "syllabi" is the plural of "syllabus"
    protected $table = 'syllabi';

    protected $fillable = ['subject_id', 'title', 'description'];

    // Relationship: A Syllabus belongs to a Subject
    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    // Relationship: A Syllabus has many Topics
    public function topics()
    {
        return $this->hasMany(Topic::class);
    }
}