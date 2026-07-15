<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403);

        $logs = AuditLog::with('actor')
            ->when($request->filled('module'), fn ($query) => $query->where('module', $request->string('module')))
            ->when($request->filled('action'), fn ($query) => $query->where('action', $request->string('action')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.audit-logs', [
            'logs' => $logs,
            'modules' => AuditLog::whereNotNull('module')->distinct()->orderBy('module')->pluck('module'),
            'actions' => AuditLog::distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
