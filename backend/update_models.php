<?php

$dir = __DIR__ . '/app/Models';
$files = glob($dir . '/*.php');

$models = [
    'User' => <<<PHP
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    protected \$fillable = [
        'society_id', 'name', 'email', 'mobile', 'password', 'role',
        'flat_number', 'avatar_url', 'fcm_token', 'is_verified'
    ];

    protected \$hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_verified' => 'boolean',
        ];
    }

    public function society() { return \$this->belongsTo(Society::class); }
    public function flat() { return \$this->hasOne(Flat::class, 'owner_user_id'); }
}
PHP,

    'Society' => <<<PHP
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Society extends Model
{
    use HasFactory;

    protected \$fillable = ['name', 'address', 'total_flats', 'plan_type'];

    public function users() { return \$this->hasMany(User::class); }
    public function flats() { return \$this->hasMany(Flat::class); }
    public function complaints() { return \$this->hasMany(Complaint::class); }
}
PHP,

    'Flat' => <<<PHP
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Flat extends Model
{
    use HasFactory;

    protected \$fillable = ['society_id', 'block', 'flat_number', 'owner_user_id', 'is_occupied'];

    protected function casts(): array
    {
        return ['is_occupied' => 'boolean'];
    }

    public function society() { return \$this->belongsTo(Society::class); }
    public function owner() { return \$this->belongsTo(User::class, 'owner_user_id'); }
    public function visitors() { return \$this->hasMany(Visitor::class); }
    public function guestPasses() { return \$this->hasMany(GuestPass::class); }
}
PHP,

    'Complaint' => <<<PHP
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Complaint extends Model
{
    use HasFactory, SoftDeletes;

    protected \$fillable = [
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

    public function society() { return \$this->belongsTo(Society::class); }
    public function raisedBy() { return \$this->belongsTo(User::class, 'raised_by_user_id'); }
    public function assignedWorker() { return \$this->belongsTo(User::class, 'assigned_worker_id'); }
    public function statusLogs() { return \$this->hasMany(ComplaintStatusLog::class); }

    public function scopePending(\$query) { return \$query->where('status', 'pending'); }
    public function scopeForSociety(\$query, \$id) { return \$query->where('society_id', \$id); }
}
PHP,

    'ComplaintStatusLog' => <<<PHP
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ComplaintStatusLog extends Model
{
    use HasFactory;

    protected \$fillable = ['complaint_id', 'status', 'changed_by_user_id', 'note'];

    public function complaint() { return \$this->belongsTo(Complaint::class); }
    public function changedBy() { return \$this->belongsTo(User::class, 'changed_by_user_id'); }
}
PHP,

    'Visitor' => <<<PHP
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Visitor extends Model
{
    use HasFactory;

    protected \$fillable = [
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

    public function society() { return \$this->belongsTo(Society::class); }
    public function flat() { return \$this->belongsTo(Flat::class); }
    public function approvedBy() { return \$this->belongsTo(User::class, 'approved_by_user_id'); }
    public function createdBy() { return \$this->belongsTo(User::class, 'created_by_user_id'); }

    public function scopeAwaitingApproval(\$query) { return \$query->where('status', 'pending'); }
}
PHP,

    'GuestPass' => <<<PHP
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GuestPass extends Model
{
    use HasFactory;

    protected \$fillable = [
        'flat_id', 'guest_name', 'guest_mobile', 'vehicle_number', 'valid_date',
        'qr_code_token', 'status', 'created_by_user_id'
    ];

    protected function casts(): array
    {
        return ['valid_date' => 'date'];
    }

    public function flat() { return \$this->belongsTo(Flat::class); }
    public function createdBy() { return \$this->belongsTo(User::class, 'created_by_user_id'); }
}
PHP,

    'Announcement' => <<<PHP
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends Model
{
    use HasFactory, SoftDeletes;

    protected \$fillable = ['society_id', 'title', 'body', 'type', 'pinned', 'posted_by_user_id'];

    protected function casts(): array
    {
        return ['pinned' => 'boolean'];
    }

    public function society() { return \$this->belongsTo(Society::class); }
    public function postedBy() { return \$this->belongsTo(User::class, 'posted_by_user_id'); }
}
PHP,

    'Event' => <<<PHP
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use HasFactory, SoftDeletes;

    protected \$fillable = ['society_id', 'title', 'description', 'event_date', 'location'];

    protected function casts(): array
    {
        return ['event_date' => 'datetime'];
    }

    public function society() { return \$this->belongsTo(Society::class); }
    public function registrations() { return \$this->hasMany(EventRegistration::class); }
}
PHP,

    'EventRegistration' => <<<PHP
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventRegistration extends Model
{
    use HasFactory;

    protected \$fillable = ['event_id', 'user_id', 'checked_in', 'qr_code_token'];

    protected function casts(): array
    {
        return ['checked_in' => 'boolean'];
    }

    public function event() { return \$this->belongsTo(Event::class); }
    public function user() { return \$this->belongsTo(User::class); }
}
PHP,

    'Payment' => <<<PHP
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected \$fillable = [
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

    public function society() { return \$this->belongsTo(Society::class); }
    public function user() { return \$this->belongsTo(User::class); }
}
PHP,

    'SosAlert' => <<<PHP
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SosAlert extends Model
{
    use HasFactory;

    protected \$fillable = [
        'society_id', 'raised_by_user_id', 'type', 'status', 'location_note',
        'resolved_by_user_id', 'resolved_at'
    ];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function society() { return \$this->belongsTo(Society::class); }
    public function raisedBy() { return \$this->belongsTo(User::class, 'raised_by_user_id'); }
    public function resolvedBy() { return \$this->belongsTo(User::class, 'resolved_by_user_id'); }
}
PHP,

    'WorkerTask' => <<<PHP
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkerTask extends Model
{
    use HasFactory;

    protected \$fillable = ['worker_id', 'complaint_id', 'status', 'started_at', 'completed_at'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function worker() { return \$this->belongsTo(User::class, 'worker_id'); }
    public function complaint() { return \$this->belongsTo(Complaint::class); }
}
PHP,
];

foreach ($files as $file) {
    $basename = basename($file, '.php');
    if (isset($models[$basename])) {
        file_put_contents($file, $models[$basename]);
        echo "Updated Model: $basename\n";
    }
}
