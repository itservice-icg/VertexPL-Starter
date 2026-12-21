<?php

namespace App\Listeners;

use App\Events\NcrWorkflowActivity;
use App\Models\NcrNotification;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class CreateNcrNotification
{
    public function handle(NcrWorkflowActivity $event): void
    {
        $report = $event->report;
        $ids = collect($report->current_owner_user_id ? [$report->current_owner_user_id] : [])
            ->merge($report->current_owner_department_id ? User::where('department_id', $report->current_owner_department_id)->where('is_active', true)->pluck('id') : [])
            ->reject(fn ($id) => Auth::id() !== null && (int) $id === (int) Auth::id())
            ->unique();
        $event_label = config('ncr.history_action_labels.'.$event->action, $event->action);
        $status_label = config('ncr.status_labels.'.$report->current_status, $report->current_status);
        $message = "{$event_label} · สถานะ: {$status_label}";
        foreach ($ids as $userId) {
            NcrNotification::create([
                'user_id' => $userId, 'ncr_report_id' => $report->id,
                'notification_type' => $event->action,
                'title' => "แจ้งเตือน {$report->ncr_no}",
                'message' => $message,
                'channel' => 'IN_APP', 'is_read' => false, 'sent_at' => now(), 'created_at' => now(),
            ]);
        }
    }
}
