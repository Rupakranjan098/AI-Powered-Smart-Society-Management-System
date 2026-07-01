<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Complaint extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'society_id', 'raised_by_user_id', 'category', 'priority', 'description',
        'voice_transcript', 'status', 'assigned_worker_id', 'before_photo_url',
        'after_photo_url', 'rating', 'feedback', 'completed_at'
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'rating' => 'integer'
        ];
    }

    public function society() { return $this->belongsTo(Society::class); }
    public function raisedBy() { return $this->belongsTo(User::class, 'raised_by_user_id'); }
    public function assignedWorker() { return $this->belongsTo(User::class, 'assigned_worker_id'); }
    public function statusLogs() { return $this->hasMany(ComplaintStatusLog::class); }

    public function scopePending($query) { return $query->where('status', 'pending'); }
    public function scopeForSociety($query, $id) { return $query->where('society_id', $id); }
}