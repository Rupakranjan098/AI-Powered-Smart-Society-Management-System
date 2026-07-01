<?php

$dir = __DIR__ . '/app/Http/Controllers';
$routesFile = __DIR__ . '/routes/api.php';
$servicesDir = __DIR__ . '/app/Services';
if (!is_dir($servicesDir)) mkdir($servicesDir, 0755, true);

$files = [
    $dir . '/ResidentController.php' => <<<PHP
<?php
namespace App\Http\Controllers;

use App\Traits\ApiResponse;
use App\Models\Complaint;
use App\Models\Visitor;
use App\Models\GuestPass;
use App\Models\Announcement;
use App\Models\Event;
use App\Models\Payment;
use App\Models\SosAlert;
use Illuminate\Http\Request;

class ResidentController extends Controller
{
    use ApiResponse;

    public function complaints(Request \$request)
    {
        \$query = Complaint::where('raised_by_user_id', \$request->user()->id);
        if (\$request->status) \$query->where('status', \$request->status);
        return \$this->success(\$query->paginate(15));
    }

    public function createComplaint(Request \$request)
    {
        \$validated = \$request->validate([
            'category' => 'required|string',
            'priority' => 'required|string',
            'description' => 'required|string',
        ]);
        
        \$complaint = Complaint::create(array_merge(\$validated, [
            'society_id' => \$request->user()->society_id,
            'raised_by_user_id' => \$request->user()->id,
            'status' => 'pending'
        ]));

        return \$this->success(\$complaint, 'Complaint created successfully', 201);
    }

    public function showComplaint(\$id)
    {
        \$complaint = Complaint::findOrFail(\$id);
        return \$this->success(\$complaint);
    }

    public function rateComplaint(Request \$request, \$id)
    {
        \$validated = \$request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'feedback' => 'nullable|string'
        ]);

        \$complaint = Complaint::where('id', \$id)->where('status', 'completed')->firstOrFail();
        \$complaint->update(\$validated);
        
        return \$this->success(\$complaint, 'Complaint rated successfully');
    }

    public function pendingVisitors(Request \$request)
    {
        if (!\$request->user()->flat) return \$this->success([]);
        \$visitors = Visitor::where('flat_id', \$request->user()->flat->id)->awaitingApproval()->get();
        return \$this->success(\$visitors);
    }

    public function approveVisitor(\$id)
    {
        \$visitor = Visitor::findOrFail(\$id);
        \$visitor->update(['status' => 'approved', 'approved_by_user_id' => auth()->id()]);
        return \$this->success(\$visitor, 'Visitor approved');
    }

    public function rejectVisitor(\$id)
    {
        \$visitor = Visitor::findOrFail(\$id);
        \$visitor->update(['status' => 'rejected', 'approved_by_user_id' => auth()->id()]);
        return \$this->success(\$visitor, 'Visitor rejected');
    }

    public function createGuestPass(Request \$request)
    {
        \$validated = \$request->validate([
            'guest_name' => 'required|string',
            'guest_mobile' => 'required|string',
            'vehicle_number' => 'nullable|string',
            'valid_date' => 'required|date',
        ]);

        \$pass = GuestPass::create(array_merge(\$validated, [
            'flat_id' => \$request->user()->flat->id,
            'qr_code_token' => uniqid('GP_'),
            'created_by_user_id' => \$request->user()->id,
        ]));

        return \$this->success(\$pass, 'Guest pass created', 201);
    }

    public function announcements(Request \$request)
    {
        return \$this->success(Announcement::where('society_id', \$request->user()->society_id)->latest()->get());
    }

    public function events(Request \$request)
    {
        return \$this->success(Event::where('society_id', \$request->user()->society_id)->latest()->get());
    }

    public function registerEvent(Request \$request, \$id)
    {
        \$event = Event::findOrFail(\$id);
        \$reg = \$event->registrations()->create([
            'user_id' => \$request->user()->id,
            'qr_code_token' => uniqid('EV_')
        ]);
        return \$this->success(\$reg, 'Registered for event', 201);
    }

    public function payments(Request \$request)
    {
        return \$this->success(Payment::where('user_id', \$request->user()->id)->get());
    }

    public function raiseSos(Request \$request)
    {
        \$validated = \$request->validate(['type' => 'required|string']);
        \$sos = SosAlert::create([
            'society_id' => \$request->user()->society_id,
            'raised_by_user_id' => \$request->user()->id,
            'type' => \$validated['type'],
        ]);
        return \$this->success(\$sos, 'SOS Raised Alert Sent', 201);
    }
}
PHP,

    $dir . '/AdminController.php' => <<<PHP
<?php
namespace App\Http\Controllers;

use App\Traits\ApiResponse;
use App\Models\Complaint;
use App\Models\Visitor;
use App\Models\Payment;
use App\Models\SosAlert;
use App\Models\User;
use App\Models\Announcement;
use App\Models\Event;
use Illuminate\Http\Request;
use App\Services\NotificationService;

class AdminController extends Controller
{
    use ApiResponse;

    public function dashboard(Request \$request)
    {
        \$societyId = \$request->user()->society_id;
        \$data = [
            'pending_complaints' => Complaint::where('society_id', \$societyId)->pending()->count(),
            'todays_visitors' => Visitor::where('society_id', \$societyId)->whereDate('created_at', today())->count(),
            'dues_collected' => Payment::where('society_id', \$societyId)->where('status', 'paid')->sum('amount'),
            'active_sos' => SosAlert::where('society_id', \$societyId)->where('status', 'active')->count(),
        ];
        return \$this->success(\$data);
    }

    public function complaints(Request \$request)
    {
        \$query = Complaint::where('society_id', \$request->user()->society_id);
        if (\$request->status) \$query->where('status', \$request->status);
        if (\$request->category) \$query->where('category', \$request->category);
        if (\$request->priority) \$query->where('priority', \$request->priority);
        return \$this->success(\$query->paginate(15));
    }

    public function assignComplaint(Request \$request, \$id)
    {
        \$validated = \$request->validate(['worker_id' => 'required|exists:users,id']);
        \$complaint = Complaint::findOrFail(\$id);
        \$complaint->update([
            'assigned_worker_id' => \$validated['worker_id'],
            'status' => 'assigned'
        ]);

        NotificationService::notifyWorkerAssigned(\$validated['worker_id'], \$complaint);

        return \$this->success(\$complaint, 'Complaint assigned to worker');
    }

    public function residents(Request \$request)
    {
        \$users = User::role('resident')->where('society_id', \$request->user()->society_id)->get();
        return \$this->success(\$users);
    }

    public function approveResident(\$id)
    {
        \$user = User::findOrFail(\$id);
        \$user->update(['is_verified' => true]);
        return \$this->success(\$user, 'Resident approved');
    }

    public function createAnnouncement(Request \$request)
    {
        \$validated = \$request->validate([
            'title' => 'required|string',
            'body' => 'required|string',
            'type' => 'required|string',
            'pinned' => 'boolean'
        ]);

        \$announcement = Announcement::create(array_merge(\$validated, [
            'society_id' => \$request->user()->society_id,
            'posted_by_user_id' => \$request->user()->id
        ]));

        NotificationService::notifyAnnouncementPosted(\$announcement);

        return \$this->success(\$announcement, 'Announcement created', 201);
    }

    public function createEvent(Request \$request)
    {
        \$validated = \$request->validate([
            'title' => 'required|string',
            'description' => 'nullable|string',
            'event_date' => 'required|date',
            'location' => 'nullable|string',
        ]);

        \$event = Event::create(array_merge(\$validated, [
            'society_id' => \$request->user()->society_id
        ]));
        return \$this->success(\$event, 'Event created', 201);
    }

    public function payments(Request \$request)
    {
        return \$this->success(Payment::where('society_id', \$request->user()->society_id)->paginate(15));
    }

    public function reports(Request \$request)
    {
        return \$this->success([
            'complaints_by_category' => Complaint::where('society_id', \$request->user()->society_id)
                ->selectRaw('category, count(*) as count')
                ->groupBy('category')
                ->get(),
        ]);
    }
}
PHP,

    $dir . '/SecurityController.php' => <<<PHP
<?php
namespace App\Http\Controllers;

use App\Traits\ApiResponse;
use App\Models\Visitor;
use App\Models\GuestPass;
use App\Models\SosAlert;
use Illuminate\Http\Request;
use App\Services\NotificationService;

class SecurityController extends Controller
{
    use ApiResponse;

    public function logVisitor(Request \$request)
    {
        \$validated = \$request->validate([
            'flat_id' => 'required|exists:flats,id',
            'visitor_name' => 'required|string',
            'visitor_mobile' => 'nullable|string',
            'vehicle_number' => 'nullable|string',
            'type' => 'required|string',
            'platform' => 'nullable|string',
        ]);

        \$visitor = Visitor::create(array_merge(\$validated, [
            'society_id' => \$request->user()->society_id,
            'status' => 'pending',
            'created_by_user_id' => \$request->user()->id,
        ]));

        NotificationService::notifyResidentOfVisitor(\$visitor);

        return \$this->success(\$visitor, 'Visitor logged, waiting for approval', 201);
    }

    public function visitorHistory(Request \$request)
    {
        return \$this->success(Visitor::where('society_id', \$request->user()->society_id)->latest()->paginate(15));
    }

    public function verifyGuestPass(Request \$request)
    {
        \$validated = \$request->validate(['qr_code_token' => 'required|string']);
        \$pass = GuestPass::where('qr_code_token', \$validated['qr_code_token'])->first();
        
        if (!\$pass) return \$this->error('Invalid QR Token', [], 404);
        if (\$pass->status !== 'pending') return \$this->error('Pass is already ' . \$pass->status, [], 400);
        if (\$pass->valid_date < today()) return \$this->error('Pass expired', [], 400);

        \$pass->update(['status' => 'used']);
        return \$this->success(\$pass, 'Guest pass verified successfully');
    }

    public function acknowledgeSos(\$id)
    {
        \$sos = SosAlert::findOrFail(\$id);
        \$sos->update([
            'status' => 'resolved',
            'resolved_by_user_id' => auth()->id(),
            'resolved_at' => now(),
        ]);
        return \$this->success(\$sos, 'SOS acknowledged and resolved');
    }
}
PHP,

    $dir . '/WorkerController.php' => <<<PHP
<?php
namespace App\Http\Controllers;

use App\Traits\ApiResponse;
use App\Models\Complaint;
use App\Models\WorkerTask;
use Illuminate\Http\Request;
use App\Services\NotificationService;

class WorkerController extends Controller
{
    use ApiResponse;

    public function tasks(Request \$request)
    {
        \$complaints = Complaint::where('assigned_worker_id', \$request->user()->id)
                               ->whereNotIn('status', ['completed', 'rejected'])
                               ->get();
        return \$this->success(\$complaints);
    }

    public function updateStatus(Request \$request, \$id)
    {
        \$validated = \$request->validate(['status' => 'required|in:accepted,on_the_way,started,completed,rejected']);
        \$complaint = Complaint::where('id', \$id)->where('assigned_worker_id', \$request->user()->id)->firstOrFail();
        
        // Simple state validation
        \$allowed = true;
        if (\$validated['status'] == 'completed' && !in_array(\$complaint->status, ['started', 'on_the_way'])) \$allowed = false;
        
        if (!\$allowed) return \$this->error('Invalid status transition', [], 400);

        \$complaint->update(['status' => \$validated['status']]);
        if (\$validated['status'] == 'completed') \$complaint->update(['completed_at' => now()]);

        NotificationService::notifyComplaintStatusChanged(\$complaint);

        return \$this->success(\$complaint, 'Status updated');
    }

    public function uploadPhoto(Request \$request, \$id)
    {
        \$request->validate([
            'type' => 'required|in:before,after',
            'photo' => 'required|image|max:5120'
        ]);

        \$complaint = Complaint::where('id', \$id)->where('assigned_worker_id', \$request->user()->id)->firstOrFail();
        
        \$path = \$request->file('photo')->store('complaints', 'public');
        \$url = asset('storage/' . \$path);

        if (\$request->type === 'before') {
            \$complaint->update(['before_photo_url' => \$url]);
        } else {
            \$complaint->update(['after_photo_url' => \$url]);
        }

        return \$this->success(\$complaint, ucfirst(\$request->type) . ' photo uploaded');
    }
}
PHP,

    $dir . '/FileUploadController.php' => <<<PHP
<?php
namespace App\Http\Controllers;

use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class FileUploadController extends Controller
{
    use ApiResponse;

    public function uploadAvatar(Request \$request)
    {
        \$request->validate(['avatar' => 'required|image|max:5120']);
        
        \$path = \$request->file('avatar')->store('avatars', 'public');
        \$url = asset('storage/' . \$path);
        
        \$request->user()->update(['avatar_url' => \$url]);
        
        return \$this->success(['url' => \$url], 'Avatar uploaded successfully');
    }
}
PHP,

    $servicesDir . '/NotificationService.php' => <<<PHP
<?php
namespace App\Services;

class NotificationService
{
    public static function notifyResidentOfVisitor(\$visitor) {
        // Stub: Phase 4 will implement FCM logic
    }
    public static function notifyWorkerAssigned(\$workerId, \$complaint) {
        // Stub: Phase 4 will implement FCM logic
    }
    public static function notifyComplaintStatusChanged(\$complaint) {
        // Stub: Phase 4 will implement FCM logic
    }
    public static function notifyAnnouncementPosted(\$announcement) {
        // Stub: Phase 4 will implement FCM logic
    }
}
PHP,

    $routesFile => <<<PHP
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ResidentController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\WorkerController;
use App\Http\Controllers\FileUploadController;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/google', [AuthController::class, 'google']);
    
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/upload/avatar', [FileUploadController::class, 'uploadAvatar']);

    // Resident Routes
    Route::middleware('role:resident')->group(function () {
        Route::get('/complaints', [ResidentController::class, 'complaints']);
        Route::post('/complaints', [ResidentController::class, 'createComplaint']);
        Route::get('/complaints/{id}', [ResidentController::class, 'showComplaint']);
        Route::post('/complaints/{id}/rate', [ResidentController::class, 'rateComplaint']);
        
        Route::get('/visitors/pending', [ResidentController::class, 'pendingVisitors']);
        Route::post('/visitors/{id}/approve', [ResidentController::class, 'approveVisitor']);
        Route::post('/visitors/{id}/reject', [ResidentController::class, 'rejectVisitor']);
        
        Route::post('/guest-passes', [ResidentController::class, 'createGuestPass']);
        
        Route::get('/announcements', [ResidentController::class, 'announcements']);
        Route::get('/events', [ResidentController::class, 'events']);
        Route::post('/events/{id}/register', [ResidentController::class, 'registerEvent']);
        
        Route::get('/payments', [ResidentController::class, 'payments']);
        Route::post('/sos', [ResidentController::class, 'raiseSos']);
    });

    // Admin Routes
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard']);
        Route::get('/complaints', [AdminController::class, 'complaints']);
        Route::post('/complaints/{id}/assign', [AdminController::class, 'assignComplaint']);
        Route::get('/residents', [AdminController::class, 'residents']);
        Route::post('/residents/{id}/approve', [AdminController::class, 'approveResident']);
        Route::post('/announcements', [AdminController::class, 'createAnnouncement']);
        Route::post('/events', [AdminController::class, 'createEvent']);
        Route::get('/payments', [AdminController::class, 'payments']);
        Route::get('/reports', [AdminController::class, 'reports']);
    });

    // Security Routes
    Route::middleware('role:security')->prefix('security')->group(function () {
        Route::post('/visitors', [SecurityController::class, 'logVisitor']);
        Route::get('/visitors/history', [SecurityController::class, 'visitorHistory']);
        Route::post('/guest-passes/verify', [SecurityController::class, 'verifyGuestPass']);
        Route::post('/sos/{id}/acknowledge', [SecurityController::class, 'acknowledgeSos']);
    });

    // Worker Routes
    Route::middleware('role:worker')->prefix('worker')->group(function () {
        Route::get('/tasks', [WorkerController::class, 'tasks']);
        Route::post('/tasks/{id}/status', [WorkerController::class, 'updateStatus']);
        Route::post('/tasks/{id}/photo', [WorkerController::class, 'uploadPhoto']);
    });
});
PHP,
];

foreach ($files as $path => $content) {
    file_put_contents($path, $content);
    echo "Updated " . basename($path) . "\n";
}
