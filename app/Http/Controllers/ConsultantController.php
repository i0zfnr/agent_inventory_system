<?php

namespace App\Http\Controllers;

use App\ActivityAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ConsultantController extends Controller
{
    public function index(Request $request): View
    {
        $query = DB::table('consultants');
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%')
                    ->orWhere('specialty', 'like', '%'.$search.'%');
            });
        }
        if (in_array($request->input('status'), ['active', 'inactive'], true)) {
            $query->where('status', $request->input('status'));
        }

        return view('admin.consultants', [
            'consultants' => $query->orderBy('name')->paginate(15)->withQueryString(),
            'summary' => [
                'total' => DB::table('consultants')->count(),
                'active' => DB::table('consultants')->where('status', 'active')->count(),
                'assigned' => DB::table('users')->where('role', 'agent')->whereNotNull('consultant_id')->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateConsultant($request);
        DB::table('consultants')->insert($data + ['created_at' => now(), 'updated_at' => now()]);
        ActivityAlerts::send('Consultant created: '.$data['name'].'.');

        return back()->with('success', 'Consultant created successfully.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless(DB::table('consultants')->where('id', $id)->exists(), 404);
        $data = $this->validateConsultant($request);
        DB::table('consultants')->where('id', $id)->update($data + ['updated_at' => now()]);
        ActivityAlerts::send('Consultant updated: '.$data['name'].'.');

        return back()->with('success', 'Consultant updated successfully.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $consultant = DB::table('consultants')->where('id', $id)->first();
        abort_unless($consultant, 404);
        DB::transaction(function () use ($id, $consultant): void {
            DB::table('users')->where('consultant_id', $id)->update(['consultant_id' => null, 'updated_at' => now()]);
            DB::table('consultants')->where('id', $id)->delete();
            ActivityAlerts::send('Consultant deleted: '.$consultant->name.'.');
        });

        return back()->with('success', 'Consultant deleted successfully.');
    }

    /** @return array<string, mixed> */
    private function validateConsultant(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'specialty' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:active,inactive'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['name'] = trim((string) $data['name']);
        $data['phone'] = trim((string) $data['phone']);
        foreach (['email', 'whatsapp', 'specialty', 'notes'] as $field) {
            if (array_key_exists($field, $data) && is_string($data[$field])) {
                $value = trim($data[$field]);
                $data[$field] = $value !== '' ? $value : null;
            }
        }
        return $data;
    }
}
