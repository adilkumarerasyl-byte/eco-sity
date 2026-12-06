<?php

namespace App\Http\Controllers;

use App\Http\Requests\BlockUserRequest;
use App\Models\User;
use App\Services\UserManagementService;
use App\Support\DateTimeHelper;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userService,
    ) {}

    public function index(Request $request): View
    {
        $query = $this->buildFilteredQuery($request);
        $users = $query->paginate(15)->withQueryString();

        return view('users.index', [
            'users' => $users,
            'search' => trim((string) $request->query('search', '')),
            'teamFilter' => (string) $request->query('team_filter', ''),
            'statusFilter' => (string) $request->query('status_filter', ''),
            'sort' => (string) $request->query('sort', 'created_at'),
            'dir' => $request->query('dir', 'desc') === 'asc' ? 'asc' : 'desc',
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $query = $this->buildFilteredQuery($request);

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            // UTF-8 BOM для корректного открытия в Microsoft Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Имя', 'Телефон', 'Email', 'Команда', 'Роль в команде', 'Статус', 'Дата регистрации'], ';');

            foreach ($query->lazy(200) as $user) {
                $membership = $user->activeMembership;
                $teamName = $membership?->team?->name ?? 'Без команды';
                $teamRole = $membership ? ($membership->is_captain ? 'Капитан' : 'Участник') : '—';
                $status = $user->is_blocked ? 'Заблокирован' : 'Активен';

                fputcsv($out, [
                    $user->id,
                    $user->name,
                    $user->formattedPhone(),
                    $user->email,
                    $teamName,
                    $teamRole,
                    $status,
                    DateTimeHelper::formatAlmaty($user->created_at),
                ], ';');
            }

            fclose($out);
        }, 'users.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function block(BlockUserRequest $request, User $user): RedirectResponse
    {
        try {
            $this->userService->blockUser($user, $request->user(), $request->validated('reason'));
        } catch (DomainException $e) {
            return redirect()->route('users.index')->with('error', $e->getMessage());
        }

        return redirect()->route('users.index')
            ->with('success', "Пользователь {$user->name} заблокирован.");
    }

    public function unblock(Request $request, User $user): RedirectResponse
    {
        try {
            $this->userService->unblockUser($user, $request->user());
        } catch (DomainException $e) {
            return redirect()->route('users.index')->with('error', $e->getMessage());
        }

        return redirect()->route('users.index')
            ->with('success', "Пользователь {$user->name} разблокирован.");
    }

    private function buildFilteredQuery(Request $request): Builder
    {
        $search = trim((string) $request->query('search', ''));
        $teamFilter = (string) $request->query('team_filter', '');
        $statusFilter = (string) $request->query('status_filter', '');
        $sort = (string) $request->query('sort', 'created_at');
        $dir = $request->query('dir', 'desc') === 'asc' ? 'asc' : 'desc';

        $query = User::query()->with(['activeMembership.team']);

        if ($search !== '') {
            $digits = preg_replace('/\D/', '', $search) ?? '';
            if (strlen($digits) === 11 && str_starts_with($digits, '8')) {
                $digits = '7'.substr($digits, 1);
            }

            $query->where(function (Builder $q) use ($search, $digits): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
                if ($digits !== '') {
                    $q->orWhere('phone', 'like', "%{$digits}%");
                }
            });
        }

        if ($teamFilter === 'in_team') {
            $query->whereHas('activeMembership');
        } elseif ($teamFilter === 'no_team') {
            $query->whereDoesntHave('activeMembership');
        }

        if ($statusFilter === 'active') {
            $query->where('is_blocked', false);
        } elseif ($statusFilter === 'blocked') {
            $query->where('is_blocked', true);
        }

        if ($sort === 'name') {
            $query->orderBy('name', $dir)->orderBy('id');
        } else {
            $query->orderBy('created_at', $dir)->orderBy('id', $dir);
        }

        return $query;
    }
}
