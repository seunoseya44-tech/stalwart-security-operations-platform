<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403);

        return view('admin.users', [
            'users' => User::latest()->paginate(15),
            'roles' => $this->roles(),
            'statuses' => ['active', 'suspended'],
            'moduleOptions' => $this->moduleOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(array_keys($this->roles()))],
            'guard_id_number' => ['nullable', 'string', 'max:80'],
            'status' => ['required', Rule::in(['active', 'suspended'])],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(array_keys($this->moduleOptions()))],
        ]);

        $data['permissions'] = $this->permissionsForRole($data['role'], $request->input('permissions', []));

        $user = User::create($data);
        AuditLog::record('created', 'User account created.', $user, [
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
        ], 'users', $request);

        return back()->with('status', 'User account created.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless(Auth::user()?->isSuperAdmin(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in(array_keys($this->roles()))],
            'guard_id_number' => ['nullable', 'string', 'max:80'],
            'status' => ['required', Rule::in(['active', 'suspended'])],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(array_keys($this->moduleOptions()))],
        ]);

        if (! $data['password']) {
            unset($data['password']);
        }

        $data['permissions'] = $this->permissionsForRole($data['role'], $request->input('permissions', []));

        $before = $user->only(['name', 'email', 'role', 'guard_id_number', 'status', 'permissions']);
        $user->update($data);
        AuditLog::record('updated', 'User account updated.', $user, [
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
            'changed' => collect($before)
                ->filter(fn ($value, $key) => json_encode($value) !== json_encode($user->{$key}))
                ->keys()
                ->values()
                ->all(),
        ], 'users', $request);

        return back()->with('status', 'User account updated.');
    }

    private function roles(): array
    {
        return [
            'super_admin' => 'Super Admin',
            'admin' => 'Admin',
            'staff' => 'Staff',
        ];
    }

    private function moduleOptions(): array
    {
        return [
            'services' => 'Services',
            'quotes' => 'Quotes',
            'contacts' => 'Enquiries',
            'guards' => 'Guards',
            'deployments' => 'Deployments',
            'clients' => 'Clients',
            'vehicles' => 'Vehicles',
            'incidents' => 'Incidents',
            'blog' => 'Blog',
            'testimonials' => 'Testimonials',
            'careers' => 'Careers',
            'settings' => 'Settings',
            'archive' => 'Archived Records',
        ];
    }

    private function permissionsForRole(string $role, array $permissions): array
    {
        return match ($role) {
            'super_admin' => ['*'],
            'admin' => array_values(array_intersect(array_keys($this->moduleOptions()), $permissions ?: User::ADMIN_MODULES)),
            default => [],
        };
    }
}
