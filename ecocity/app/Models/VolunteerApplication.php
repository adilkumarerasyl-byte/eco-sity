<?php

namespace App\Models;

use App\Enums\ParticipationFormat;
use App\Enums\VolunteerApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerApplication extends Model
{
    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'participation_format',
        'team_name',
        'direction_id',
        'preferred_times',
        'comment',
    ];

    protected function casts(): array
    {
        return [
            'participation_format' => ParticipationFormat::class,
            'preferred_times' => 'array',
            'status' => VolunteerApplicationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function createdUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_user_id');
    }
}
