<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Flat extends Model
{
    use HasFactory;

    protected $fillable = ['society_id', 'block', 'flat_number', 'owner_user_id', 'is_occupied'];

    protected function casts(): array
    {
        return ['is_occupied' => 'boolean'];
    }

    public function society() { return $this->belongsTo(Society::class); }
    public function owner() { return $this->belongsTo(User::class, 'owner_user_id'); }
    public function visitors() { return $this->hasMany(Visitor::class); }
    public function guestPasses() { return $this->hasMany(GuestPass::class); }
}