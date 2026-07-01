<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Society extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'address', 'total_flats', 'plan_type'];

    public function users() { return $this->hasMany(User::class); }
    public function flats() { return $this->hasMany(Flat::class); }
    public function complaints() { return $this->hasMany(Complaint::class); }
}