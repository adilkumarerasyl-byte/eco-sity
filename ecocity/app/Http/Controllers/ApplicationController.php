<?php

namespace App\Http\Controllers;

use App\Enums\VolunteerApplicationStatus;
use App\Http\Requests\RejectVolunteerApplicationRequest;
use App\Models\VolunteerApplication;
use App\Services\VolunteerApplicationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function __construct(
        private readonly VolunteerApplicationService $service,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', VolunteerApplicationStatus::Pending->value);
        $search = trim((string) $request->query('search', ''));

        $query = VolunteerApplication::query()
            ->with(['direction', 'reviewer']);

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status === VolunteerApplicationStatus::Pending->value) {
            $query->orderBy('created_at')->orderBy('id');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }

        $applications = $query->paginate(15)->withQueryString();

        return view('applications.index', [
            'applications' => $applications,
            'currentStatus' => $status,
            'search' => $search,
            'statuses' => VolunteerApplicationStatus::cases(),
        ]);
    }

    public function approve(Request $request, VolunteerApplication $application): RedirectResponse
    {
        try {
            $result = $this->service->approve($application, $request->user());
        } catch (DomainException $e) {
            return redirect()->route('applications.index')->with('error', $e->getMessage());
        }

        $redirect = redirect()->route('applications.index')
            ->with('success', "Заявка №{$application->id} одобрена. Создан пользователь {$result['user']->email}.");

        if ($result['warning']) {
            $redirect->with('warning', $result['warning']);
        }

        return $redirect;
    }

    public function reject(RejectVolunteerApplicationRequest $request, VolunteerApplication $application): RedirectResponse
    {
        try {
            $this->service->reject($application, $request->user(), $request->validated('reason'));
        } catch (DomainException $e) {
            return redirect()->route('applications.index')->with('error', $e->getMessage());
        }

        return redirect()->route('applications.index')
            ->with('success', "Заявка №{$application->id} отклонена.");
    }
}
