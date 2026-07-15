<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\AppNotification;
use App\Models\Guard;
use App\Models\GuardDeployment;
use App\Models\IncidentReport;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IncidentReportController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user?->isStaff(), 403);

        $guard = $user->guard_id_number
            ? Guard::where('guard_id_number', $user->guard_id_number)->first()
            : null;

        if (! $user->isAdmin() && ! $guard) {
            return back()
                ->withInput()
                ->withErrors(['guard' => 'Your staff account must be linked to a guard profile before you can submit incident reports.']);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:120'],
            'incident_at' => ['nullable', 'date'],
            'location' => ['required', 'string', 'max:255'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'description' => ['required', 'string', 'max:5000'],
            'action_taken' => ['nullable', 'string', 'max:5000'],
            'police_contacted' => ['nullable'],
            'evidence_upload' => ['nullable', 'array'],
            'evidence_upload.*' => ['file', 'max:12288'],
        ]);

        if (! $user->isAdmin()) {
            $allowedClientIds = $this->assignedDeployments($user, $guard)
                ->pluck('client_id')
                ->filter()
                ->values()
                ->all();

            abort_if(($data['client_id'] ?? null) && ! in_array((int) $data['client_id'], $allowedClientIds, true), 403);
        }

        if ($request->hasFile('evidence_upload')) {
            $data['evidence_paths'] = collect($request->file('evidence_upload'))
                ->map(fn ($file) => [
                    'name' => $file->getClientOriginalName(),
                    'path' => $file->store('incidents/evidence', 'public'),
                ])
                ->all();
        }

        unset($data['evidence_upload']);

        $data['guard_id'] = $guard?->id;
        $data['police_contacted'] = $request->boolean('police_contacted');
        $data['status'] = 'new';
        $data['action_taken'] = trim(($data['action_taken'] ?? '')."\nReported by {$user->name} from staff portal.");

        $incident = IncidentReport::create($data);
        AuditLog::record('submitted', 'Staff incident report submitted.', $incident, [
            'title' => $incident->title,
            'guard_id_number' => $user->guard_id_number,
            'location' => $incident->location,
        ], 'incidents', $request);

        User::whereIn('role', ['super_admin', 'admin'])
            ->where('status', 'active')
            ->get()
            ->each(fn (User $admin) => AppNotification::notify(
                $admin,
                'New staff incident report',
                "{$incident->title} was submitted from {$incident->location}.",
                route('admin.resources.edit', ['incidents', $incident->id]),
                'warning',
                ['incident_id' => $incident->id, 'reported_by' => $user->name]
            ));

        return back()->with('status', 'Incident report submitted for admin review.');
    }

    private function assignedDeployments($user, ?Guard $guard)
    {
        return GuardDeployment::query()
            ->where(function ($query) use ($user, $guard) {
                $query->whereJsonContains('assigned_guard_ids', $user->guard_id_number)
                    ->orWhere('supervisor', $user->name);

                if ($guard) {
                    $query->orWhere('supervisor', $guard->full_name);
                }
            })
            ->get();
    }
}
