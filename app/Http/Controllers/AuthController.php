<?php

namespace App\Http\Controllers;

use App\ActivityAlerts;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'role' => strtolower(trim((string) $request->input('role', 'agent'))),
        ]);

        $rules = [
            'role' => ['required', 'in:agent,staff,admin'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
        $credentials = $request->validate($rules);
        $selectedRole = $credentials['role'];

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'role' => $selectedRole,
            'status' => 'active',
        ], $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'The email, password, or account type is invalid.'])
                ->withInput($request->only('email', 'remember', 'role'));
        }

        $user = Auth::user();
        $request->session()->regenerate();

        if ($user->role !== 'admin' && app(\App\Services\MaintenanceScheduleService::class)->isActive()) {
            return redirect()->route('maintenance');
        }

        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'staff' => redirect()->route('staff.dashboard'),
            'agent' => redirect()->route('agent.dashboard'),
            default => tap(Auth::logout(), function () use ($request): void {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            })->with('error', 'The selected account role is invalid.'),
        };
    }

    public function showSignup(): View
    {
        return view('auth.signup');
    }

    public function signup(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            'phone' => isset($validated['phone']) && trim($validated['phone']) !== '' ? trim($validated['phone']) : null,
            'password' => Hash::make($validated['password']),
            'role' => 'agent',
            'status' => 'active',
        ]);

        ActivityAlerts::send('New Agent registered: '.$user->name.'.', $user->id);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('agent.dashboard');
    }

    public function showStaffSetup(): View
    {
        return view('auth.staff-setup');
    }

    public function staffSetup(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'staff_id' => strtoupper(trim((string) $request->input('staff_id'))),
        ]);

        $validated = $request->validate([
            'staff_id' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $staffCode = DB::table('staff_registration_codes')
                ->whereRaw('UPPER(code) = ?', [strtoupper($validated['staff_id'])])
                ->where('status', 'active')
                ->whereNull('used_by')
                ->lockForUpdate()
                ->first();

            if (! $staffCode) {
                throw ValidationException::withMessages([
                    'staff_id' => 'The Staff ID is invalid, has already been used, or has been revoked.',
                ]);
            }

            $user = User::create([
                'name' => trim($validated['name']),
                'email' => $validated['email'],
                'phone' => isset($validated['phone']) && trim($validated['phone']) !== '' ? trim($validated['phone']) : null,
                'password' => Hash::make($validated['password']),
                'role' => 'staff',
                'status' => 'active',
            ]);

            DB::table('staff_registration_codes')->where('id', $staffCode->id)->update([
                'status' => 'used',
                'used_by' => $user->id,
                'used_at' => now(),
                'updated_at' => now(),
            ]);

            ActivityAlerts::send('New Staff activated: '.$user->name.'.', $user->id);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('staff.dashboard')
            ->with('success', 'Staff account activated successfully.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been logged out successfully.');
    }
}
