<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['society_id', 'title', 'body', 'type', 'pinned', 'posted_by_user_id'];

    protected function casts(): array
    {
        return ['pinned' => 'boolean'];
    }

    public function society() { return $this->belongsTo(Society::class); }
    public function postedBy() { return $this->belongsTo(User::class, 'posted_by_user_id'); }
}