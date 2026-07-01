<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'society_id', 'user_id', 'type', 'amount', 'due_date', 'status',
        'razorpay_order_id', 'razorpay_payment_id', 'paid_at'
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }

    public function society() { return $this->belongsTo(Society::class); }
    public function user() { return $this->belongsTo(User::class); }
}