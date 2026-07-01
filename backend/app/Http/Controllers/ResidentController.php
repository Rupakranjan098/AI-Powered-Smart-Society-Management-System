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

    public function complaints(Request $request)
    {
        $query = Complaint::where('raised_by_user_id', $request->user()->id);
        if ($request->status) $query->where('status', $request->status);
        return $this->success($query->paginate(15));
    }

    public function createComplaint(Request $request)
    {
        $validated = $request->validate([
            'category' => 'required|string',
            'priority' => 'required|string',
            'description' => 'required|string',
        ]);
        
        $complaint = Complaint::create(array_merge($validated, [
            'society_id' => $request->user()->society_id,
            'raised_by_user_id' => $request->user()->id,
            'status' => 'pending'
        ]));

        return $this->success($complaint, 'Complaint created successfully', 201);
    }

    public function showComplaint($id)
    {
        $complaint = Complaint::findOrFail($id);
        return $this->success($complaint);
    }

    public function rateComplaint(Request $request, $id)
    {
        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'feedback' => 'nullable|string'
        ]);

        $complaint = Complaint::where('id', $id)->where('status', 'completed')->firstOrFail();
        $complaint->update($validated);
        
        return $this->success($complaint, 'Complaint rated successfully');
    }

    public function pendingVisitors(Request $request)
    {
        if (!$request->user()->flat) return $this->success([]);
        $visitors = Visitor::where('flat_id', $request->user()->flat->id)->awaitingApproval()->get();
        return $this->success($visitors);
    }

    public function approveVisitor($id)
    {
        $visitor = Visitor::findOrFail($id);
        $visitor->update(['status' => 'approved', 'approved_by_user_id' => auth()->id()]);
        return $this->success($visitor, 'Visitor approved');
    }

    public function rejectVisitor($id)
    {
        $visitor = Visitor::findOrFail($id);
        $visitor->update(['status' => 'rejected', 'approved_by_user_id' => auth()->id()]);
        return $this->success($visitor, 'Visitor rejected');
    }

    public function createGuestPass(Request $request)
    {
        $validated = $request->validate([
            'guest_name' => 'required|string',
            'guest_mobile' => 'required|string',
            'vehicle_number' => 'nullable|string',
            'valid_date' => 'required|date',
        ]);

        $pass = GuestPass::create(array_merge($validated, [
            'flat_id' => $request->user()->flat->id,
            'qr_code_token' => uniqid('GP_'),
            'created_by_user_id' => $request->user()->id,
        ]));

        return $this->success($pass, 'Guest pass created', 201);
    }

    public function announcements(Request $request)
    {
        return $this->success(Announcement::where('society_id', $request->user()->society_id)->latest()->get());
    }

    public function events(Request $request)
    {
        return $this->success(Event::where('society_id', $request->user()->society_id)->latest()->get());
    }

    public function registerEvent(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $reg = $event->registrations()->create([
            'user_id' => $request->user()->id,
            'qr_code_token' => uniqid('EV_')
        ]);
        return $this->success($reg, 'Registered for event', 201);
    }

    public function payments(Request $request)
    {
        return $this->success(Payment::where('user_id', $request->user()->id)->get());
    }

    public function raiseSos(Request $request)
    {
        $validated = $request->validate(['type' => 'required|string']);
        $sos = SosAlert::create([
            'society_id' => $request->user()->society_id,
            'raised_by_user_id' => $request->user()->id,
            'type' => $validated['type'],
        ]);
        return $this->success($sos, 'SOS Raised Alert Sent', 201);
    }
}