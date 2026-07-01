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

    public function logVisitor(Request $request)
    {
        $validated = $request->validate([
            'flat_id' => 'required|exists:flats,id',
            'visitor_name' => 'required|string',
            'visitor_mobile' => 'nullable|string',
            'vehicle_number' => 'nullable|string',
            'type' => 'required|string',
            'platform' => 'nullable|string',
        ]);

        $visitor = Visitor::create(array_merge($validated, [
            'society_id' => $request->user()->society_id,
            'status' => 'pending',
            'created_by_user_id' => $request->user()->id,
        ]));

        NotificationService::notifyResidentOfVisitor($visitor);

        return $this->success($visitor, 'Visitor logged, waiting for approval', 201);
    }

    public function visitorHistory(Request $request)
    {
        return $this->success(Visitor::where('society_id', $request->user()->society_id)->latest()->paginate(15));
    }

    public function verifyGuestPass(Request $request)
    {
        $validated = $request->validate(['qr_code_token' => 'required|string']);
        $pass = GuestPass::where('qr_code_token', $validated['qr_code_token'])->first();
        
        if (!$pass) return $this->error('Invalid QR Token', [], 404);
        if ($pass->status !== 'pending') return $this->error('Pass is already ' . $pass->status, [], 400);
        if ($pass->valid_date < today()) return $this->error('Pass expired', [], 400);

        $pass->update(['status' => 'used']);
        return $this->success($pass, 'Guest pass verified successfully');
    }

    public function acknowledgeSos($id)
    {
        $sos = SosAlert::findOrFail($id);
        $sos->update([
            'status' => 'resolved',
            'resolved_by_user_id' => auth()->id(),
            'resolved_at' => now(),
        ]);
        return $this->success($sos, 'SOS acknowledged and resolved');
    }
}