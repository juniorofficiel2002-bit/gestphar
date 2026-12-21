<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Campaign extends Model
{
    protected $fillable = [
        'created_by',
        'name',
        'subject_fr',
        'subject_en',
        'message_fr',
        'message_en',
        'audience',
        'status',
        'scheduled_at',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(CampaignRecipient::class);
    }

    public function sentRecipients(): HasMany
    {
        return $this->recipients()
            ->where('status', 'sent');
    }

    public function failedRecipients(): HasMany
    {
        return $this->recipients()
            ->where('status', 'failed');
    }

    public function pendingRecipients(): HasMany
    {
        return $this->recipients()
            ->where('status', 'pending');
    }

    public function canEdit(): bool
    {
        return $this->status === 'draft';
    }

    public function subjectFor(string $locale): string
    {
        return $locale === 'en'
            ? $this->subject_en
            : $this->subject_fr;
    }

    public function messageFor(string $locale): string
    {
        return $locale === 'en'
            ? $this->message_en
            : $this->message_fr;
    }
}