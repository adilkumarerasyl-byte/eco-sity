<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\EventRegistrationMember;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function show(Request $request): View
    {
        $user = $request->user()->load([
            'activeMembership.team',
            'volunteerApplication.direction',
        ]);

        // Мероприятия, на которые пользователь лично включён в снимок подтверждённой регистрации
        $memberEntries = EventRegistrationMember::query()
            ->with(['registration.event.direction', 'registration.team'])
            ->where('user_id', $user->id)
            ->whereHas('registration', function ($q): void {
                $q->where('status', RegistrationStatus::Confirmed->value);
            })
            ->get();

        $upcomingEvents = $memberEntries
            ->filter(fn (EventRegistrationMember $m): bool => in_array(
                $m->registration->event->status,
                [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed],
                true
            ))
            ->sortBy(fn (EventRegistrationMember $m) => $m->registration->event->starts_at);

        $pastEvents = $memberEntries
            ->filter(fn (EventRegistrationMember $m): bool => $m->registration->event->status === EventStatus::Completed)
            ->sortByDesc(fn (EventRegistrationMember $m) => $m->registration->event->starts_at);

        return view('profile.show', [
            'user' => $user,
            'membership' => $user->activeMembership,
            'application' => $user->volunteerApplication,
            'upcomingEvents' => $upcomingEvents,
            'pastEvents' => $pastEvents,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $old = $user->only(['name', 'email', 'phone']);

        $user->fill([
            'name' => trim($request->validated('name')),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
        ]);
        $user->save();

        $this->audit->log(
            'profile_updated',
            $user,
            'User',
            $user->id,
            $old,
            $user->only(['name', 'email', 'phone']),
            $user->email,
            $request
        );

        return redirect()->route('profile.show')
            ->with('success', 'Данные профиля успешно обновлены.');
    }

    public function showPasswordForm(): View
    {
        return view('profile.password');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $newPassword = $request->validated('password');

        $user->password = $newPassword;
        $user->must_change_password = false;
        $user->save();

        Auth::logoutOtherDevices($newPassword);

        $this->audit->log('password_changed', $user, 'User', $user->id, null, null, $user->email, $request);

        return redirect()->route('profile.show')
            ->with('success', 'Пароль успешно изменён. Все другие сессии завершены.');
    }
}
