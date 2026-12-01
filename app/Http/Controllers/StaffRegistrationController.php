<?php

namespace App\Http\Controllers;

use App\ActivityAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StaffRegistrationController extends Controller
{
    public function index(): View
    {
        return view('admin.staff-registration', [
            'codes' => DB::table('staff_registration_codes')
                ->leftJoin('users as used_users', 'used_users.id', '=', 'staff_registration_codes.used_by')
                ->select('staff_registration_codes.*', 'used_users.name as used_by_name')
                ->orderByDesc('staff_registration_codes.id')
                ->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'min:6', 'max:64', 'regex:/^[A-Za-z0-9\-_]+$/', 'unique:staff_registration_codes,code'],
        ]);

        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        if ($code === '') {
            do {
                $code = 'STAFF-'.strtoupper(Str::random(10));
            } while (DB::table('staff_registration_codes')->where('code', $code)->exists());
        }

        DB::table('staff_registration_codes')->insert([
            'code' => $code,
            'label' => isset($data['label']) && trim($data['label']) !== '' ? trim($data['label']) : null,
            'status' => 'active',
            'created_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        ActivityAlerts::send('New Staff ID created: '.$code.'.');

        return back()->with('success', 'Staff ID created: '.$code);
    }

    public function revoke(int $id): RedirectResponse
    {
        $code = DB::table('staff_registration_codes')->where('id', $id)->first();
        abort_unless($code, 404);

        if ($code->status === 'used') {
            return back()->withErrors(['staff_id' => 'A Staff ID that has already been used cannot be revoked.']);
        }

        DB::table('staff_registration_codes')->where('id', $id)->update([
            'status' => 'revoked',
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Staff ID revoked.');
    }
}
