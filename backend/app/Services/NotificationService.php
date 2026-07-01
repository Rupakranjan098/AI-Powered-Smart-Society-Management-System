<?php

namespace App\Services;

use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    protected $messaging;

    public function __construct(Messaging $messaging = null)
    {
        $this->messaging = $messaging;
    }

    public function sendToUser(User $user, string $title, string $body, array $data = [])
    {
        if (!$this->messaging || !$user->fcm_token) {
            Log::info("Mock Push to User {$user->id}: {$title} - {$body}");
            return;
        }

        try {
            $message = CloudMessage::withTarget('token', $user->fcm_token)
                ->withNotification(Notification::create($title, $body))
                ->withData($data);
                
            $this->messaging->send($message);
        } catch (\Exception $e) {
            Log::error('FCM send error: ' . $e->getMessage());
        }
    }

    public function notifyResidentOfVisitor($visitor)
    {
        if ($visitor->flat && $visitor->flat->users->count() > 0) {
            foreach ($visitor->flat->users as $user) {
                $this->sendToUser(
                    $user, 
                    'Visitor Alert', 
                    "{$visitor->visitor_name} ({$visitor->platform}) is at the gate.",
                    ['type' => 'visitor', 'id' => (string) $visitor->id]
                );
            }
        }
    }

    public function notifyWorkerAssigned($complaint)
    {
        if ($complaint->assignedWorker) {
            $this->sendToUser(
                $complaint->assignedWorker,
                'New Task Assigned',
                "You have a new {$complaint->category} task at Flat {$complaint->raisedByUser->flat?->flat_number}.",
                ['type' => 'complaint', 'id' => (string) $complaint->id]
            );
        }
    }

    public function notifyComplaintStatusChanged($complaint)
    {
        $this->sendToUser(
            $complaint->raisedByUser,
            'Complaint Update',
            "Your complaint regarding {$complaint->category} is now {$complaint->status}.",
            ['type' => 'complaint', 'id' => (string) $complaint->id]
        );
    }

    public function notifyAnnouncementPosted($announcement, $societyId)
    {
        $users = User::where('society_id', $societyId)->where('role', 'resident')->get();
        foreach ($users as $user) {
            $this->sendToUser(
                $user,
                "Announcement: {$announcement->title}",
                $announcement->body,
                ['type' => 'announcement']
            );
        }
    }

    public function notifySOSAlert($sos)
    {
        $securityGuards = User::where('society_id', $sos->society_id)->where('role', 'security')->get();
        $admins = User::where('society_id', $sos->society_id)->where('role', 'admin')->get();
        
        $title = "EMERGENCY: " . strtoupper($sos->type);
        $body = "SOS Alert triggered by {$sos->raisedByUser->name} at Flat {$sos->raisedByUser->flat?->flat_number}!";
        $data = ['type' => 'sos', 'id' => (string) $sos->id];

        foreach ($securityGuards as $guard) {
            $this->sendToUser($guard, $title, $body, $data);
        }
        foreach ($admins as $admin) {
            $this->sendToUser($admin, $title, $body, $data);
        }

        if (in_array($sos->type, ['medical', 'fire'])) {
            $block = $sos->raisedByUser->flat?->block;
            if ($block) {
                // Notify neighbors
                $neighbors = User::where('society_id', $sos->society_id)
                    ->where('role', 'resident')
                    ->whereHas('flat', function($q) use ($block) {
                        $q->where('block', $block);
                    })->get();
                    
                foreach ($neighbors as $neighbor) {
                    if ($neighbor->id !== $sos->raised_by_user_id) {
                        $this->sendToUser($neighbor, $title, "EMERGENCY in Block {$block}! " . $body, $data);
                    }
                }
            }
        }
    }
}