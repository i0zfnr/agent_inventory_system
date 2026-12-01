<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingsController extends Controller
{
    private const ACCENT_COLORS = ['ais-blue', 'indigo', 'violet', 'teal', 'emerald', 'orange', 'rose'];

    public function index(): View
    {
        $consultant = null;
        if (auth()->user()->role === 'agent') {
            $consultant = \Illuminate\Support\Facades\DB::table('users')
                ->leftJoin('consultants', 'consultants.id', '=', 'users.consultant_id')
                ->where('users.id', auth()->id())
                ->select('consultants.name', 'consultants.whatsapp', 'consultants.phone')
                ->first();
        }

        return view('settings', [
            'consultantName' => $consultant?->name ?: config('services.consultant.name'),
            'consultantWhatsapp' => $consultant?->whatsapp ?: $consultant?->phone ?: config('services.consultant.whatsapp'),
            'accentColor' => auth()->user()->accent_color ?: 'ais-blue',
            'maintenanceSetting' => auth()->user()->role === 'admin' ? app(\App\Services\MaintenanceScheduleService::class)->current() : null,
        ]);
    }

    public function update(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'theme' => ['sometimes', 'required', 'in:dark,light'],
            'accent_color' => ['sometimes', 'required', 'in:'.implode(',', self::ACCENT_COLORS)],
        ]);

        if ($data === []) {
            throw ValidationException::withMessages(['appearance' => 'Choose a theme or accent color to save.']);
        }

        if (isset($data['theme'])) {
            session(['theme' => $data['theme']]);
        }

        if (isset($data['accent_color'])) {
            DB::table('users')->where('id', auth()->id())->update([
                'accent_color' => $data['accent_color'],
                'updated_at' => now(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'accent_color' => $data['accent_color']]);
            }
        }

        return back()->with('success', isset($data['accent_color']) ? 'Accent color saved.' : 'Appearance settings saved.');
    }
}
