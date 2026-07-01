<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Sos;
use App\Services\NotificationService;
use App\Models\User;

class CheckStaleSos extends Command
{
    protected $signature = 'app:check-stale-sos';
    protected $description = 'Escalate active SOS alerts older than 2 minutes';

    public function handle(NotificationService $notificationService)
    {
        $staleAlerts = Sos::where('status', 'active')
            ->where('created_at', '<=', now()->subMinutes(2))
            ->get();

        foreach ($staleAlerts as $sos) {
            $title = "URGENT ESCALATION: UNACKNOWLEDGED " . strtoupper($sos->type);
            $body = "SOS Alert at Flat {$sos->raisedByUser->flat?->flat_number} has not been acknowledged for 2 minutes!";
            $data = ['type' => 'sos_escalation', 'id' => (string) $sos->id];

            // Notify everyone in the society for max visibility
            $allUsers = User::where('society_id', $sos->society_id)->where('id', '!=', $sos->raised_by_user_id)->get();
            foreach ($allUsers as $user) {
                $notificationService->sendToUser($user, $title, $body, $data);
            }

            // Optionally auto-mark as escalated to prevent spamming every minute
            $sos->update(['status' => 'escalated']);
        }
    }
}
