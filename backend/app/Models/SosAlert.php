<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SosAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'society_id', 'raised_by_user_id', 'type', 'status', 'location_note',
        'resolved_by_user_id', 'resolved_at'
    ];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function society() { return $this->belongsTo(Society::class); }
    public function raisedBy() { return $this->belongsTo(User::class, 'raised_by_user_id'); }
    public function resolvedBy() { return $this->belongsTo(User::class, 'resolved_by_user_id'); }
}