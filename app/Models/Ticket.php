<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $fillable = [
        'user_id', 'assignee_id', 'room_id', 'category_id',
        'description', 'photo', 'status', 'priority',
        'ai_status', 'ai_advice', 'reject_reason'
    ];
    public function author() { return $this->belongsTo(User::class, 'user_id'); }
    public function assignee() { return $this->belongsTo(User::class, 'assignee_id'); }
    public function room() { return $this->belongsTo(Room::class); }
    public function category() { return $this->belongsTo(Category::class); }
    public function statusHistories() { return $this->hasMany(StatusHistory::class)->latest(); }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'new' => 'Новая',
            'in_progress' => 'В работе',
            'completed' => 'Выполнена',
            'rejected' => 'Отклонена',
            'canceled' => 'Отменена',
            default => $status,
        };
    }
}

