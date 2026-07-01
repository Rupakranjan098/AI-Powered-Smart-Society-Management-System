<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GuestPass extends Model
{
    use HasFactory;

    protected $fillable = [
        'flat_id', 'guest_name', 'guest_mobile', 'vehicle_number', 'valid_date',
        'qr_code_token', 'status', 'created_by_user_id'
    ];

    protected function casts(): array
    {
        return ['valid_date' => 'date'];
    }

    public function flat() { return $this->belongsTo(Flat::class); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by_user_id'); }
}