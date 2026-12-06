<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\ReportService;
use App\Support\DateTimeHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $fromUtc = $dateFrom !== '' ? DateTimeHelper::parseAlmatyToUtc($dateFrom.' 00:00:00') : null;
        $toUtc = $dateTo !== '' ? DateTimeHelper::parseAlmatyToUtc($dateTo.' 23:59:59') : null;

        $summary = $this->reportService->getDirectionSummary($fromUtc, $toUtc);
        $topVolunteers = $this->reportService->getTopVolunteers($fromUtc, $toUtc);

        $events = Event::query()
            ->with('direction')
            ->where('status', '!=', EventStatus::Draft->value)
            ->when($fromUtc, fn ($q) => $q->where('starts_at', '>=', $fromUtc))
            ->when($toUtc, fn ($q) => $q->where('starts_at', '<=', $toUtc))
            ->orderByDesc('starts_at')
            ->limit(50)
            ->get();

        return view('reports.index', [
            'summary' => $summary,
            'topVolunteers' => $topVolunteers,
            'events' => $events,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    public function eventReport(Event $event): View
    {
        $report = $this->reportService->getEventReport($event);

        return view('reports.event', $report);
    }

    public function exportEventCsv(Event $event): StreamedResponse
    {
        $report = $this->reportService->getEventReport($event);

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Мероприятие', 'Команда', 'Участник', 'Email', 'Телефон', 'Присутствие', 'Дата отметки'], ';');

            foreach ($report['registrations'] as $reg) {
                foreach ($reg->members as $member) {
                    $status = match ($member->attended) {
                        true => 'Присутствовал',
                        false => 'Отсутствовал',
                        null => 'Не отмечено',
                    };

                    fputcsv($out, [
                        $report['event']->title,
                        $reg->team->name,
                        $member->user->name,
                        $member->user->email,
                        $member->user->formattedPhone(),
                        $status,
                        DateTimeHelper::formatAlmaty($member->marked_at),
                    ], ';');
                }
            }

            fclose($out);
        }, "event-{$event->id}-report.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
