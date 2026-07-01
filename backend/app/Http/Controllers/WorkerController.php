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

    public function tasks(Request $request)
    {
        $complaints = Complaint::where('assigned_worker_id', $request->user()->id)
                               ->whereNotIn('status', ['completed', 'rejected'])
                               ->get();
        return $this->success($complaints);
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate(['status' => 'required|in:accepted,on_the_way,started,completed,rejected']);
        $complaint = Complaint::where('id', $id)->where('assigned_worker_id', $request->user()->id)->firstOrFail();
        
        // Simple state validation
        $allowed = true;
        if ($validated['status'] == 'completed' && !in_array($complaint->status, ['started', 'on_the_way'])) $allowed = false;
        
        if (!$allowed) return $this->error('Invalid status transition', [], 400);

        $complaint->update(['status' => $validated['status']]);
        if ($validated['status'] == 'completed') $complaint->update(['completed_at' => now()]);

        NotificationService::notifyComplaintStatusChanged($complaint);

        return $this->success($complaint, 'Status updated');
    }

    public function uploadPhoto(Request $request, $id)
    {
        $request->validate([
            'type' => 'required|in:before,after',
            'photo' => 'required|image|max:5120'
        ]);

        $complaint = Complaint::where('id', $id)->where('assigned_worker_id', $request->user()->id)->firstOrFail();
        
        $path = $request->file('photo')->store('complaints', 'public');
        $url = asset('storage/' . $path);

        if ($request->type === 'before') {
            $complaint->update(['before_photo_url' => $url]);
        } else {
            $complaint->update(['after_photo_url' => $url]);
        }

        return $this->success($complaint, ucfirst($request->type) . ' photo uploaded');
    }
}