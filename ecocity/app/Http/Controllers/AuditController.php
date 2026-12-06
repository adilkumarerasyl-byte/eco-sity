<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->query('user_id', '');
        $entityType = trim((string) $request->query('entity_type', ''));
        $action = trim((string) $request->query('action', ''));
        $dateFrom = $request->query('date_from', '');
        $dateTo = $request->query('date_to', '');

        $query = AuditLog::query()->with('user');

        if ($userId !== '') {
            if ($userId === 'system') {
                $query->whereNull('user_id');
            } else {
                $query->where('user_id', (int) $userId);
            }
        }

        if ($entityType !== '') {
            $query->where('entity_type', $entityType);
        }

        if ($action !== '') {
            $query->where('action', $action);
        }

        if ($dateFrom !== '') {
            $fromUtc = DateTimeHelper::parseAlmatyToUtc($dateFrom.' 00:00:00');
            if ($fromUtc) {
                $query->where('created_at', '>=', $fromUtc);
            }
        }

        if ($dateTo !== '') {
            $toUtc = DateTimeHelper::parseAlmatyToUtc($dateTo.' 23:59:59');
            if ($toUtc) {
                $query->where('created_at', '<=', $toUtc);
            }
        }

        $logs = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString();

        $entityTypes = AuditLog::query()->whereNotNull('entity_type')->distinct()->orderBy('entity_type')->pluck('entity_type');
        $actions = AuditLog::query()->distinct()->orderBy('action')->pluck('action');
        $users = User::orderBy('name')->get(['id', 'name', 'email']);

        return view('audit.index', [
            'logs' => $logs,
            'users' => $users,
            'entityTypes' => $entityTypes,
            'actions' => $actions,
            'userId' => $userId,
            'entityType' => $entityType,
            'action' => $action,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }
}
