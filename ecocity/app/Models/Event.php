<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    protected $fillable = [
        'title',
        'direction_id',
        'description',
        'starts_at',
        'ends_at',
        'location',
        'max_participants',
        'registration_starts_at',
        'registration_ends_at',
        'cancellation_reason',
        'image_thumb',
        'image_full',
        'version',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_starts_at' => 'datetime',
            'registration_ends_at' => 'datetime',
            'status' => EventStatus::class,
            'max_participants' => 'integer',
            'version' => 'integer',
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(EventStatusHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function confirmedRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)->where('status', RegistrationStatus::Confirmed->value);
    }

    public function waitlistedRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)
            ->where('status', RegistrationStatus::Waitlisted->value)
            ->orderBy('waitlisted_at')
            ->orderBy('id');
    }

    public function thumbUrl(): string
    {
        if ($this->image_thumb && Storage::disk('public')->exists($this->image_thumb)) {
            return Storage::url($this->image_thumb);
        }

        return $this->direction?->placeholder_image ?? '/assets/images/event-park.jpg';
    }

    public function fullImageUrl(): string
    {
        if ($this->image_full && Storage::disk('public')->exists($this->image_full)) {
            return Storage::url($this->image_full);
        }

        return $this->direction?->placeholder_image ?? '/assets/images/event-park.jpg';
    }

    public function occupiedSeats(): int
    {
        if (array_key_exists('occupied_seats', $this->attributes)) {
            return (int) $this->attributes['occupied_seats'];
        }

        return (int) $this->confirmedRegistrations()->sum('team_size');
    }

    public function freeSeats(): int
    {
        return max(0, $this->max_participants - $this->occupiedSeats());
    }

    public function isRegistrationPeriodActive(): bool
    {
        $now = now();

        return $this->status === EventStatus::RegistrationOpen
            && $now->greaterThanOrEqualTo($this->registration_starts_at)
            && $now->lessThanOrEqualTo($this->registration_ends_at);
    }

    public function isAttendanceEditable(): bool
    {
        if ($this->status !== EventStatus::Completed) {
            return false;
        }

        return now()->lessThanOrEqualTo($this->ends_at->copy()->addDays(config('ecocity.attendance_edit_days', 7)));
    }
}
