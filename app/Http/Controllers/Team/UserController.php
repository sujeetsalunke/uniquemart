<?php

namespace App\Http\Controllers\Team;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        $users = User::with(['role', 'employee.reportingManager', 'company'])->get();
        $roles = Role::all();
        $managers = User::where('company_id', Auth::user()->company_id)->get();

        return Inertia::render('Team/Users/Index', [
            'users' => $users,
            'roles' => $roles,
            'managers' => $managers,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'email' => 'required|email|max:191|unique:users,email',
            'phone' => 'nullable|string|max:32',
            'role_id' => 'required|exists:roles,id',
            'department' => 'nullable|string|max:64',
            'designation' => 'nullable|string|max:64',
            'reporting_manager_id' => 'nullable|exists:users,id',
        ]);

        $companyId = Auth::user()->company_id;

        $user = User::create([
            'company_id' => $companyId,
            'role_id' => $validated['role_id'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make('Password@123'),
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

        return back()->with('success', 'Employee account created successfully! Default password is Password@123');
    }
}
