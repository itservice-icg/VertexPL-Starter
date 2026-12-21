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
        $required = config('ncr.notification_permissions.'.$report->current_status);
        $departmentIds = $report->current_owner_department_id
            ? User::where('department_id', $report->current_owner_department_id)->where('is_active', true)->get()
                ->filter(fn (User $u) => ! $required || collect($required)->contains(fn ($permission) => $u->can($permission)))
                ->pluck('id')
            : [];
        $ids = collect($report->current_owner_user_id ? [$report->current_owner_user_id] : [])
            ->merge($departmentIds)
            ->reject(fn ($id) => Auth::id() !== null && (int) $id === (int) Auth::id())
            ->unique();
        // Once an NCR is closed nothing is left to act on: earlier alerts are marked read
        // (history stays) so the unread badge does not linger. The closing notice below stays unread.
        if ($report->current_status === 'CLOSED') {
            NcrNotification::where('ncr_report_id', $report->id)->where('is_read', false)
                ->update(['is_read' => true, 'read_at' => now()]);
        }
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
