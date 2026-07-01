<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkerTask extends Model
{
    use HasFactory;

    protected $fillable = ['worker_id', 'complaint_id', 'status', 'started_at', 'completed_at'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function worker() { return $this->belongsTo(User::class, 'worker_id'); }
    public function complaint() { return $this->belongsTo(Complaint::class); }
}