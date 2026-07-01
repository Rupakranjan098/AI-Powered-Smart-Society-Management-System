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

    public function dashboard(Request $request)
    {
        $societyId = $request->user()->society_id;
        $data = [
            'pending_complaints' => Complaint::where('society_id', $societyId)->pending()->count(),
            'todays_visitors' => Visitor::where('society_id', $societyId)->whereDate('created_at', today())->count(),
            'dues_collected' => Payment::where('society_id', $societyId)->where('status', 'paid')->sum('amount'),
            'active_sos' => SosAlert::where('society_id', $societyId)->where('status', 'active')->count(),
        ];
        return $this->success($data);
    }

    public function complaints(Request $request)
    {
        $query = Complaint::where('society_id', $request->user()->society_id);
        if ($request->status) $query->where('status', $request->status);
        if ($request->category) $query->where('category', $request->category);
        if ($request->priority) $query->where('priority', $request->priority);
        return $this->success($query->paginate(15));
    }

    public function assignComplaint(Request $request, $id)
    {
        $validated = $request->validate(['worker_id' => 'required|exists:users,id']);
        $complaint = Complaint::findOrFail($id);
        $complaint->update([
            'assigned_worker_id' => $validated['worker_id'],
            'status' => 'assigned'
        ]);

        NotificationService::notifyWorkerAssigned($validated['worker_id'], $complaint);

        return $this->success($complaint, 'Complaint assigned to worker');
    }

    public function residents(Request $request)
    {
        $users = User::role('resident')->where('society_id', $request->user()->society_id)->get();
        return $this->success($users);
    }

    public function approveResident($id)
    {
        $user = User::findOrFail($id);
        $user->update(['is_verified' => true]);
        return $this->success($user, 'Resident approved');
    }

    public function createAnnouncement(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string',
            'body' => 'required|string',
            'type' => 'required|string',
            'pinned' => 'boolean'
        ]);

        $announcement = Announcement::create(array_merge($validated, [
            'society_id' => $request->user()->society_id,
            'posted_by_user_id' => $request->user()->id
        ]));

        NotificationService::notifyAnnouncementPosted($announcement);

        return $this->success($announcement, 'Announcement created', 201);
    }

    public function createEvent(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string',
            'description' => 'nullable|string',
            'event_date' => 'required|date',
            'location' => 'nullable|string',
        ]);

        $event = Event::create(array_merge($validated, [
            'society_id' => $request->user()->society_id
        ]));
        return $this->success($event, 'Event created', 201);
    }

    public function payments(Request $request)
    {
        return $this->success(Payment::where('society_id', $request->user()->society_id)->paginate(15));
    }

    public function reports(Request $request)
    {
        return $this->success([
            'complaints_by_category' => Complaint::where('society_id', $request->user()->society_id)
                ->selectRaw('category, count(*) as count')
                ->groupBy('category')
                ->get(),
        ]);
    }
}