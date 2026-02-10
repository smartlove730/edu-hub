<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Topic extends Model
{
    use HasFactory;

    protected $fillable = [
        'syllabus_id', 
        'title', 
        'ai_prompt_used', 
        'content', 
        'is_ai_generated'
    ];

    // Relationship: A Topic belongs to a Syllabus Unit
    public function syllabus()
    {
        return $this->belongsTo(Syllabus::class);
    }
}