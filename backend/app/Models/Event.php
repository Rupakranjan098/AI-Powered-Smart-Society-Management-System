<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['society_id', 'title', 'description', 'event_date', 'location'];

    protected function casts(): array
    {
        return ['event_date' => 'datetime'];
    }

    public function society() { return $this->belongsTo(Society::class); }
    public function registrations() { return $this->hasMany(EventRegistration::class); }
}