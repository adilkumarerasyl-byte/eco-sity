<?php

namespace App\Http\Controllers;

use App\Http\Requests\VolunteerApplicationRequest;
use App\Models\Direction;
use App\Services\VolunteerApplicationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class VolunteerController extends Controller
{
    public function __construct(
        private readonly VolunteerApplicationService $service,
    ) {}

    public function show(): View
    {
        return view('volunteer.show', [
            'directions' => Direction::orderBy('id')->get(),
        ]);
    }

    public function store(VolunteerApplicationRequest $request): RedirectResponse
    {
        // Honeypot для ботов: делаем вид, что заявка принята, но ничего не сохраняем
        if (filled($request->input('website'))) {
            return redirect()->route('volunteer.thanks')->with('application_number', random_int(1000, 9999));
        }

        $rateKey = 'volunteer_form:'.$request->ip();
        $maxPerHour = (int) config('ecocity.volunteer_form_rate_limit', 3);

        if (RateLimiter::tooManyAttempts($rateKey, $maxPerHour)) {
            abort(429);
        }

        RateLimiter::hit($rateKey, 3600);

        try {
            $app = $this->service->submit($request->validated());
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->withErrors(['email' => $e->getMessage()])
                ->with('existing_user_hint', str_contains($e->getMessage(), 'уже зарегистрирован'));
        }

        return redirect()->route('volunteer.thanks')->with('application_number', $app->id);
    }

    public function thanks(): View
    {
        return view('volunteer.thanks', [
            'applicationNumber' => session('application_number'),
        ]);
    }
}
