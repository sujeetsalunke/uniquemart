<?php

namespace App\Http\Controllers\Team;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        $this->ensurePermission('users', 'view');
        $companyId = Auth::user()->company_id;
        $users = User::where('company_id', $companyId)
            ->with(['role', 'employee.reportingManager', 'company'])
            ->orderBy('id', 'asc')
            ->get();

        $roles = Role::all();
        $managers = User::where('company_id', $companyId)->where('status', 'active')->get();

        return Inertia::render('Team/Users/Index', [
            'users' => $users,
            'roles' => $roles,
            'managers' => $managers,
        ]);
    }

    public function store(Request $request)
    {
        $this->ensurePermission('users', 'create');
        $companyId = Auth::user()->company_id;

        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'email' => 'required|email|max:191|unique:users,email',
            'phone' => 'nullable|string|max:32',
            'role_id' => 'required|exists:roles,id',
            'department' => 'nullable|string|max:64',
            'designation' => 'nullable|string|max:64',
            'reporting_manager_id' => ['nullable', Rule::exists('users', 'id')->where('company_id', $companyId)],
        ]);

        $targetRole = Role::findOrFail($validated['role_id']);
        if ($targetRole->name === 'super_admin' && Auth::user()?->role?->name !== 'super_admin') {
            abort(403, 'Only a Super Admin can assign the Super Admin role.');
        }

        $user = User::create([
            'company_id' => $companyId,
            'role_id' => $validated['role_id'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make(Str::random(64)),
            'status' => 'active',
        ]);

        Employee::create([
            'company_id' => $companyId,
            'user_id' => $user->id,
            'reporting_manager_id' => $validated['reporting_manager_id'] ?? null,
            'department' => $validated['department'] ?? null,
            'designation' => $validated['designation'] ?? null,
            'joining_date' => now()->toDateString(),
        ]);

        try {
            $status = Password::sendResetLink(['email' => $user->email], function ($recipient, $token) {
                $recipient->notify(new \App\Notifications\CompanyResetPassword($token, true));
                event(new \Illuminate\Auth\Events\PasswordResetLinkSent($recipient));
            });
        } catch (\Throwable $exception) {
            Employee::where('user_id', $user->id)->delete();
            $user->delete();

            return back()->withErrors(['email' => 'Password setup email could not be sent. Check SMTP settings; no account was created.']);
        }

        if ($status !== Password::RESET_LINK_SENT) {
            Employee::where('user_id', $user->id)->delete();
            $user->delete();

            return back()->withErrors(['email' => __($status).' No account was created.']);
        }

        return back()->with('success', "Employee account created. A password setup link was sent to {$user->email}.");
    }

    public function update(Request $request, $id)
    {
        $this->ensurePermission('users', 'update');
        $companyId = Auth::user()->company_id;
        $user = User::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'phone' => 'nullable|string|max:32',
            'role_id' => 'required|exists:roles,id',
            'department' => 'nullable|string|max:64',
            'designation' => 'nullable|string|max:64',
            'reporting_manager_id' => ['nullable', Rule::exists('users', 'id')->where('company_id', $companyId)],
        ]);

        $targetRole = Role::findOrFail($validated['role_id']);
        if ($targetRole->name === 'super_admin' && Auth::user()?->role?->name !== 'super_admin') {
            abort(403, 'Only a Super Admin can assign the Super Admin role.');
        }

        $user->name = $validated['name'];
        $user->phone = $validated['phone'] ?? null;
        $user->role_id = $validated['role_id'];
        $user->save();

        Employee::updateOrCreate(
            ['company_id' => $companyId, 'user_id' => $user->id],
            [
                'reporting_manager_id' => $validated['reporting_manager_id'] ?? null,
                'department' => $validated['department'] ?? null,
                'designation' => $validated['designation'] ?? null,
            ]
        );

        return back()->with('success', "Employee {$user->name}'s profile updated successfully!");
    }

    public function toggleStatus($id)
    {
        $this->ensurePermission('users', 'update');
        if (Auth::id() == $id) {
            return back()->withErrors(['error' => 'Security Guard: You cannot deactivate your own active session account!']);
        }

        $companyId = Auth::user()->company_id;
        $user = User::where('company_id', $companyId)->findOrFail($id);

        $user->status = ($user->status === 'active') ? 'inactive' : 'active';
        $user->save();

        $action = $user->status === 'active' ? 'activated' : 'deactivated';
        return back()->with('success', "Employee {$user->name} has been {$action} successfully.");
    }

    public function resetPassword($id)
    {
        $this->ensurePermission('users', 'update');
        $companyId = Auth::user()->company_id;
        $user = User::where('company_id', $companyId)->findOrFail($id);

        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } catch (\Throwable $exception) {
            return back()->withErrors(['email' => 'Password reset email could not be sent. Check SMTP settings and try again.']);
        }

        if ($status !== Password::RESET_LINK_SENT) {
            return back()->withErrors(['email' => __($status)]);
        }

        return back()->with('success', "A password reset link was sent to {$user->email}.");
    }

    public function updateTargets(Request $request, $id)
    {
        $this->ensurePermission('users', 'update');
        $companyId = Auth::user()->company_id;
        $user = User::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'daily_calls_target' => 'required|integer|min:1|max:500',
            'daily_interested_target' => 'required|integer|min:1|max:200',
            'monthly_quotations_target' => 'required|integer|min:1|max:1000',
            'monthly_revenue_target' => 'required|numeric|min:0',
        ]);

        \App\Models\EmployeeTarget::updateOrCreate(
            ['company_id' => $companyId, 'user_id' => $user->id],
            $validated
        );

        return back()->with('success', "Performance targets updated for {$user->name}.");
    }
}

