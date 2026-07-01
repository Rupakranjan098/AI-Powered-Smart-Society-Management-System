<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ComplaintStatusLog extends Model
{
    use HasFactory;

    protected $fillable = ['complaint_id', 'status', 'changed_by_user_id', 'note'];

    public function complaint() { return $this->belongsTo(Complaint::class); }
    public function changedBy() { return $this->belongsTo(User::class, 'changed_by_user_id'); }
}