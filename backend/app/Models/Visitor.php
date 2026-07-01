<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Visitor extends Model
{
    use HasFactory;

    protected $fillable = [
        'society_id', 'flat_id', 'visitor_name', 'visitor_mobile', 'vehicle_number',
        'type', 'platform', 'status', 'approved_by_user_id', 'entry_time', 'exit_time',
        'qr_code_token', 'created_by_user_id'
    ];

    protected function casts(): array
    {
        return [
            'entry_time' => 'datetime',
            'exit_time' => 'datetime',
        ];
    }

    public function society() { return $this->belongsTo(Society::class); }
    public function flat() { return $this->belongsTo(Flat::class); }
    public function approvedBy() { return $this->belongsTo(User::class, 'approved_by_user_id'); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by_user_id'); }

    public function scopeAwaitingApproval($query) { return $query->where('status', 'pending'); }
}