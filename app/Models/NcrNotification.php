<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NcrNotification extends Model
{
    public $timestamps = false;
    protected $table = 'notifications';
    protected $guarded = ['id'];
    protected $casts = ['is_read' => 'boolean', 'read_at' => 'datetime', 'sent_at' => 'datetime', 'created_at' => 'datetime'];
    /**
     * Thai message for display. Rows created before the Thai wording existed
     * stored a raw status code ("สถานะเปลี่ยนเป็น CODE"); translate those too.
     */
    public function getDisplayMessageAttribute(): string
    {
        $message = (string) $this->message;
        if (preg_match('/^สถานะเปลี่ยนเป็น ([A-Z_]+)$/', $message, $m)) {
            return 'สถานะเปลี่ยนเป็น '.config('ncr.status_labels.'.$m[1], $m[1]);
        }
        return $message;
    }
    public function user() { return $this->belongsTo(User::class); }
    public function report() { return $this->belongsTo(NcrReport::class, 'ncr_report_id'); }
}
