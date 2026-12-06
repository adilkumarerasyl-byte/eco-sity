<?php

namespace App\Http\Controllers;

use App\Exceptions\NotEnoughSeatsException;
use App\Http\Requests\ExcludeTeamRequest;
use App\Http\Requests\SaveAttendanceRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventRegistrationController extends Controller
{
    public function __construct(
        private readonly EventRegistrationService $registrationService,
    ) {}

    public function register(Request $request, Event $event): RedirectResponse
    {
        try {
            $this->registrationService->registerTeam($event, $request->user());
        } catch (NotEnoughSeatsException $e) {
            return redirect()->route('events.show', $event->id)
                ->with('error', $e->getMessage())
                ->with('offer_waitlist', true);
        } catch (DomainException $e) {
            return redirect()->route('events.show', $event->id)->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', $event->id)
            ->with('success', 'Команда успешно зарегистрирована на мероприятие.');
    }

    public function joinWaitlist(Request $request, Event $event): RedirectResponse
    {
        try {
            $this->registrationService->joinWaitlist($event, $request->user());
        } catch (DomainException $e) {
            return redirect()->route('events.show', $event->id)->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', $event->id)
            ->with('success', 'Команда добавлена в лист ожидания.');
    }

    public function cancel(Request $request, Event $event): RedirectResponse
    {
        try {
            $this->registrationService->cancelRegistration($event, $request->user());
        } catch (DomainException $e) {
            return redirect()->route('events.show', $event->id)->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', $event->id)
            ->with('success', 'Регистрация команды отменена.');
    }

    public function exclude(ExcludeTeamRequest $request, Event $event, EventRegistration $registration): RedirectResponse
    {
        try {
            $this->registrationService->excludeTeamByAdmin($event, $registration, $request->user(), $request->validated('reason'));
        } catch (DomainException $e) {
            return redirect()->route('events.show', $event->id)->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', $event->id)
            ->with('success', 'Команда исключена из мероприятия.');
    }

    public function saveAttendance(SaveAttendanceRequest $request, Event $event): RedirectResponse
    {
        try {
            $this->registrationService->saveAttendance($event, $request->user(), $request->validated('attended') ?? []);
        } catch (DomainException $e) {
            return redirect()->route('events.show', $event->id)->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', $event->id)
            ->with('success', 'Отметки присутствия сохранены.');
    }
}
