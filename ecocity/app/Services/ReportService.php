<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Сводный отчёт по направлениям за период (агрегирующие SQL-запросы).
     *
     * @return Collection<int, object>
     */
    public function getDirectionSummary(?Carbon $fromUtc, ?Carbon $toUtc): Collection
    {
        $eventStats = DB::table('directions')
            ->leftJoin('events', function ($join) use ($fromUtc, $toUtc): void {
                $join->on('events.direction_id', '=', 'directions.id');
                if ($fromUtc) {
                    $join->where('events.starts_at', '>=', $fromUtc);
                }
                if ($toUtc) {
                    $join->where('events.starts_at', '<=', $toUtc);
                }
            })
            ->selectRaw('
                directions.id,
                directions.name,
                SUM(CASE WHEN events.status = ? THEN 1 ELSE 0 END) AS draft_count,
                SUM(CASE WHEN events.status = ? THEN 1 ELSE 0 END) AS open_count,
                SUM(CASE WHEN events.status = ? THEN 1 ELSE 0 END) AS closed_count,
                SUM(CASE WHEN events.status = ? THEN 1 ELSE 0 END) AS completed_count,
                SUM(CASE WHEN events.status = ? THEN 1 ELSE 0 END) AS cancelled_count
            ', [
                EventStatus::Draft->value,
                EventStatus::RegistrationOpen->value,
                EventStatus::RegistrationClosed->value,
                EventStatus::Completed->value,
                EventStatus::Cancelled->value,
            ])
            ->groupBy('directions.id', 'directions.name')
            ->orderBy('directions.id')
            ->get()
            ->keyBy('id');

        $regStats = DB::table('events')
            ->join('event_registrations', function ($join): void {
                $join->on('event_registrations.event_id', '=', 'events.id')
                    ->where('event_registrations.status', '=', RegistrationStatus::Confirmed->value);
            })
            ->leftJoin('event_registration_members', 'event_registration_members.event_registration_id', '=', 'event_registrations.id')
            ->when($fromUtc, fn ($q) => $q->where('events.starts_at', '>=', $fromUtc))
            ->when($toUtc, fn ($q) => $q->where('events.starts_at', '<=', $toUtc))
            ->selectRaw('
                events.direction_id,
                COUNT(DISTINCT event_registrations.team_id) AS unique_teams,
                COUNT(DISTINCT event_registration_members.user_id) AS unique_participants,
                SUM(CASE WHEN events.status = ? AND event_registration_members.attended = 1 THEN 1 ELSE 0 END) AS attended_count,
                SUM(CASE WHEN events.status = ? AND event_registration_members.attended IS NOT NULL THEN 1 ELSE 0 END) AS marked_count
            ', [EventStatus::Completed->value, EventStatus::Completed->value])
            ->groupBy('events.direction_id')
            ->get()
            ->keyBy('direction_id');

        $occupancySub = DB::table('events')
            ->leftJoin('event_registrations', function ($join): void {
                $join->on('event_registrations.event_id', '=', 'events.id')
                    ->where('event_registrations.status', '=', RegistrationStatus::Confirmed->value);
            })
            ->where('events.status', '!=', EventStatus::Draft->value)
            ->when($fromUtc, fn ($q) => $q->where('events.starts_at', '>=', $fromUtc))
            ->when($toUtc, fn ($q) => $q->where('events.starts_at', '<=', $toUtc))
            ->selectRaw('
                events.id,
                events.direction_id,
                events.max_participants,
                COALESCE(SUM(event_registrations.team_size), 0) AS occupied
            ')
            ->groupBy('events.id', 'events.direction_id', 'events.max_participants');

        $occupancyStats = DB::query()
            ->fromSub($occupancySub, 'ev_occ')
            ->selectRaw('direction_id, ROUND(AVG((occupied / max_participants) * 100), 1) AS avg_occupancy')
            ->groupBy('direction_id')
            ->get()
            ->keyBy('direction_id');

        return $eventStats->map(function ($row) use ($regStats, $occupancyStats): object {
            $reg = $regStats->get($row->id);
            $occ = $occupancyStats->get($row->id);
            $marked = (int) ($reg->marked_count ?? 0);
            $attended = (int) ($reg->attended_count ?? 0);

            return (object) [
                'id' => $row->id,
                'name' => $row->name,
                'draft_count' => (int) $row->draft_count,
                'open_count' => (int) $row->open_count,
                'closed_count' => (int) $row->closed_count,
                'completed_count' => (int) $row->completed_count,
                'cancelled_count' => (int) $row->cancelled_count,
                'unique_teams' => (int) ($reg->unique_teams ?? 0),
                'unique_participants' => (int) ($reg->unique_participants ?? 0),
                'avg_occupancy' => (float) ($occ->avg_occupancy ?? 0),
                'attendance_percent' => $marked > 0 ? round(($attended / $marked) * 100, 1) : 0.0,
            ];
        })->values();
    }

    /**
     * Топ-10 волонтёров по количеству посещённых мероприятий за период.
     *
     * @return Collection<int, object>
     */
    public function getTopVolunteers(?Carbon $fromUtc, ?Carbon $toUtc): Collection
    {
        return DB::table('event_registration_members')
            ->join('event_registrations', 'event_registrations.id', '=', 'event_registration_members.event_registration_id')
            ->join('events', 'events.id', '=', 'event_registrations.event_id')
            ->join('users', 'users.id', '=', 'event_registration_members.user_id')
            ->where('event_registrations.status', RegistrationStatus::Confirmed->value)
            ->where('events.status', EventStatus::Completed->value)
            ->where('event_registration_members.attended', true)
            ->when($fromUtc, fn ($q) => $q->where('events.starts_at', '>=', $fromUtc))
            ->when($toUtc, fn ($q) => $q->where('events.starts_at', '<=', $toUtc))
            ->selectRaw('users.id, users.name, users.email, COUNT(DISTINCT events.id) AS attended_events')
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('attended_events')
            ->orderBy('users.name')
            ->limit(10)
            ->get();
    }

    /**
     * Данные отчёта по конкретному мероприятию.
     *
     * @return array{event: Event, registrations: Collection<int, EventRegistration>, total_members: int, attended_count: int, absent_count: int}
     */
    public function getEventReport(Event $event): array
    {
        $event->load('direction');

        $registrations = $event->confirmedRegistrations()
            ->with(['team', 'members.user'])
            ->orderBy('confirmed_at')
            ->get();

        $totalMembers = 0;
        $attendedCount = 0;
        $absentCount = 0;

        foreach ($registrations as $reg) {
            foreach ($reg->members as $member) {
                $totalMembers++;
                if ($member->attended === true) {
                    $attendedCount++;
                } elseif ($member->attended === false) {
                    $absentCount++;
                }
            }
        }

        return [
            'event' => $event,
            'registrations' => $registrations,
            'total_members' => $totalMembers,
            'attended_count' => $attendedCount,
            'absent_count' => $absentCount,
        ];
    }
}
