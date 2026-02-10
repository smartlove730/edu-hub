<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class University extends Model
{
    use HasFactory;

    protected $fillable = ['state_id', 'name', 'website_url'];

    // Relationship: A University belongs to a State
    public function state()
    {
        return $this->belongsTo(State::class);
    }

    // Relationship: A University has many Courses
    public function courses()
    {
        return $this->hasMany(Course::class);
    }
}