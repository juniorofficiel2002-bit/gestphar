<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportConversation extends Model
{
    protected $fillable = [
        'reference',
        'user_id',
        'order_id',
        'assigned_to',
        'subject',
        'category',
        'priority',
        'status',
        'last_message_at',
        'closed_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'assigned_to'
        );
    }

    public function messages(): HasMany
    {
        return $this->hasMany(
            SupportMessage::class,
            'conversation_id'
        );
    }

    public function latestMessage(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(SupportMessage::class, 'conversation_id')->latestOfMany();
    }

    public function unreadForClient(): HasMany
    {
        return $this->messages()
            ->where('sender_type', 'admin')
            ->whereNull('read_at');
    }

    public function unreadForAdmin(): HasMany
    {
        return $this->messages()
            ->where('sender_type', 'client')
            ->whereNull('read_at');
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    public function isResolved(): bool
    {
        return $this->status === 'resolved';
    }

    public function canReceiveMessages(): bool
    {
        return in_array(
            $this->status,
            ['open', 'in_progress'],
            true
        );
    }
}