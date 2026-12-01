<?php

namespace App\Http\Controllers;

use App\ActivityAlerts;
use App\Services\AgentCategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function agents(Request $request): View
    {
        $query = DB::table('users')
            ->leftJoin('agent_categories', 'agent_categories.id', '=', 'users.agent_category_id')
            ->leftJoin('consultants', 'consultants.id', '=', 'users.consultant_id')
            ->where('users.role', 'agent')
            ->select('users.*', 'agent_categories.name as category_name', 'consultants.name as consultant_name');

        $this->applyUserFilters($query, $request, true);

        return view('admin.users', [
            'users' => $query->latest('users.created_at')->paginate(12)->withQueryString(),
            'role' => 'agent',
            'categories' => DB::table('agent_categories')->whereNull('deleted_at')->orderBy('level')->get(),
            'consultants' => DB::table('consultants')->where('status', 'active')->orderBy('name')->get(),
            'summary' => $this->userSummary('agent'),
            'categoryCounts' => DB::table('agent_categories')->whereNull('agent_categories.deleted_at')->leftJoin('users', function ($join): void { $join->on('users.agent_category_id', '=', 'agent_categories.id')->where('users.role', '=', 'agent'); })
                ->select('agent_categories.*')->selectRaw('COUNT(users.id) as agents_count')->groupBy('agent_categories.id')->orderBy('agent_categories.level')->get(),
        ]);
    }

    public function staff(Request $request): View
    {
        $query = DB::table('users')->where('role', 'staff');
        $this->applyUserFilters($query, $request, false);

        return view('admin.users', [
            'users' => $query->latest('created_at')->paginate(12)->withQueryString(),
            'role' => 'staff',
            'categories' => collect(),
            'consultants' => collect(),
            'summary' => $this->userSummary('staff'),
        ]);
    }

    /**
     * @param \Illuminate\Database\Query\Builder $query
     */
    private function applyUserFilters($query, Request $request, bool $includeCategory): void
    {
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($builder) use ($search): void {
                $builder->where('users.name', 'like', '%'.$search.'%')
                    ->orWhere('users.email', 'like', '%'.$search.'%')
                    ->orWhere('users.phone', 'like', '%'.$search.'%');
            });
        }

        if (in_array($request->input('status'), ['active', 'inactive'], true)) {
            $query->where('users.status', $request->input('status'));
        }

        if ($includeCategory && $request->filled('category')) {
            $category = (int) $request->input('category');
            if ($category > 0) {
                $query->where('users.agent_category_id', $category);
            }
        }
    }

    /** @return array{total:int,active:int,inactive:int} */
    private function userSummary(string $role): array
    {
        $base = DB::table('users')->where('role', $role);

        return [
            'total' => (clone $base)->count(),
            'active' => (clone $base)->where('status', 'active')->count(),
            'inactive' => (clone $base)->where('status', 'inactive')->count(),
        ];
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'in:agent'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];

        if ($request->input('role') === 'agent') {
            $rules['agent_category_id'] = ['nullable', 'integer', Rule::exists('agent_categories', 'id')->whereNull('deleted_at')];
            $rules['consultant_id'] = ['nullable', 'integer', 'exists:consultants,id'];
            $rules['address'] = ['nullable', 'string', 'max:1000'];
        }

        $data = $request->validate($rules);

        DB::transaction(function () use ($data): void {
            $userId = DB::table('users')->insertGetId([
                'name' => trim($data['name']),
                'email' => strtolower(trim($data['email'])),
                'phone' => isset($data['phone']) && trim($data['phone']) !== '' ? trim($data['phone']) : null,
                'role' => $data['role'],
                'agent_category_id' => $data['role'] === 'agent' ? (($data['agent_category_id'] ?? null) ?: app(AgentCategoryService::class)->defaultId()) : null,
                'address' => $data['role'] === 'agent' ? ($data['address'] ?? null) : null,
                'consultant_id' => $data['role'] === 'agent' ? ($data['consultant_id'] ?? null) : null,
                'password' => Hash::make($data['password']),
                'status' => 'active',
                'must_change_password' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($data['role'] === 'agent') {
                $categoryId = ($data['agent_category_id'] ?? null) ?: app(AgentCategoryService::class)->defaultId();
                app(AgentCategoryService::class)->recordInitial($userId, (int) $categoryId, ! empty($data['agent_category_id']) ? 'manual' : 'default_assignment', ! empty($data['agent_category_id']) ? auth()->id() : null, ! empty($data['agent_category_id']) ? 'Selected during Admin account creation.' : 'System default assigned during Admin account creation.');
            }

            ActivityAlerts::send(ucfirst($data['role']).' created: '.$data['name'].'.', $userId);
        });

        return back()->with('success', ucfirst($data['role']).' created successfully.');
    }

    public function updateUser(Request $request, int $id): RedirectResponse
    {
        $user = DB::table('users')->where('id', $id)->whereIn('role', ['agent', 'staff'])->first();
        abort_unless($user, 404);

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', 'in:active,inactive'],
        ];

        if ($user->role === 'agent') {
            $rules['agent_category_id'] = ['nullable', 'integer', Rule::exists('agent_categories', 'id')->whereNull('deleted_at')];
            $rules['consultant_id'] = ['nullable', 'integer', 'exists:consultants,id'];
        }

        $data = $request->validate($rules);
        $changes = [
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => isset($data['phone']) && trim($data['phone']) !== '' ? trim($data['phone']) : null,
            'status' => $data['status'],
            'updated_at' => now(),
        ];

        if ($user->role === 'agent') {
            $changes['agent_category_id'] = ($data['agent_category_id'] ?? null) ?: app(AgentCategoryService::class)->defaultId();
            $changes['consultant_id'] = $data['consultant_id'] ?? null;
        }
        if ($user->email !== $changes['email']) {
            $changes['email_verified_at'] = null;
        }

        DB::transaction(function () use ($id, $changes, $data, $user): void {
            if ($user->role === 'agent' && (int) $user->agent_category_id !== (int) $changes['agent_category_id']) {
                app(AgentCategoryService::class)->assign((int) $id, (int) $changes['agent_category_id'], 'manual', auth()->id(), 'Changed by Admin from Agents Management.');
            }
            DB::table('users')->where('id', $id)->update($changes);
            ActivityAlerts::send('User updated: '.$data['name'].'.', $id);
        });

        return back()->with('success', 'User updated successfully.');
    }

    public function deleteUser(int $id): RedirectResponse
    {
        $user = DB::table('users')->where('id', $id)->whereIn('role', ['agent', 'staff'])->first();
        abort_unless($user, 404);

        if ($user->role === 'agent' && DB::table('orders')->where('user_id', $id)->exists()) {
            return back()->withErrors(['user' => 'This agent has order history. Deactivate the account instead of deleting it.']);
        }

        DB::transaction(function () use ($id, $user): void {
            DB::table('users')->where('id', $id)->delete();
            ActivityAlerts::send(ucfirst($user->role).' deleted: '.$user->name.'.');
        });

        return back()->with('success', ucfirst($user->role).' deleted successfully.');
    }

    public function exportAgents(): StreamedResponse
    {
        $agents = DB::table('users')
            ->leftJoin('agent_categories', 'agent_categories.id', '=', 'users.agent_category_id')
            ->where('users.role', 'agent')
            ->select('users.name', 'users.email', 'users.phone', 'users.status', 'users.address', 'agent_categories.name as category')
            ->orderBy('users.name')
            ->get();

        return response()->streamDownload(function () use ($agents): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['name', 'email', 'phone', 'status', 'category', 'address']);
            foreach ($agents as $agent) {
                fputcsv($stream, [$agent->name, $agent->email, $agent->phone, $agent->status, $agent->category, $agent->address]);
            }
            fclose($stream);
        }, 'agents-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importAgents(Request $request): RedirectResponse|StreamedResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if (! $handle) {
            return back()->with('error', 'Unable to open the uploaded CSV file.');
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            return back()->with('error', 'The CSV file is empty.');
        }

        $header = array_map(fn ($value) => strtolower(trim((string) $value)), $header);
        foreach (['name', 'email'] as $requiredColumn) {
            if (! in_array($requiredColumn, $header, true)) {
                fclose($handle);
                return back()->with('error', "CSV must contain the {$requiredColumn} column.");
            }
        }

        $categories = DB::table('agent_categories')->whereNull('deleted_at')->pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [strtolower(trim($name)) => $id]);
        $credentials = [];
        $skipped = 0;

        DB::transaction(function () use ($handle, $header, $categories, &$credentials, &$skipped): void {
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) !== count($header)) {
                    $skipped++;
                    continue;
                }

                $data = array_combine($header, $row);
                $name = trim((string) ($data['name'] ?? ''));
                $email = strtolower(trim((string) ($data['email'] ?? '')));
                if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || DB::table('users')->where('email', $email)->exists()) {
                    $skipped++;
                    continue;
                }

                $status = strtolower(trim((string) ($data['status'] ?? 'active')));
                if (! in_array($status, ['active', 'inactive'], true)) {
                    $status = 'active';
                }

                $categoryName = strtolower(trim((string) ($data['category'] ?? '')));
                $temporaryPassword = Str::password(14);

                $id = DB::table('users')->insertGetId([
                    'name' => substr($name, 0, 100),
                    'email' => $email,
                    'phone' => ($phone = trim((string) ($data['phone'] ?? ''))) !== '' ? substr($phone, 0, 30) : null,
                    'status' => $status,
                    'role' => 'agent',
                    'agent_category_id' => $categories[$categoryName] ?? app(AgentCategoryService::class)->defaultId(),
                    'address' => ($address = trim((string) ($data['address'] ?? ''))) !== '' ? substr($address, 0, 1000) : null,
                    'password' => Hash::make($temporaryPassword),
                    'must_change_password' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                app(AgentCategoryService::class)->recordInitial($id, (int) ($categories[$categoryName] ?? app(AgentCategoryService::class)->defaultId()), $categoryName !== '' && isset($categories[$categoryName]) ? 'manual' : 'default_assignment', null, 'Assigned during Agent CSV import.');

                $credentials[] = ['name' => $name, 'email' => $email, 'temporary_password' => $temporaryPassword];
                ActivityAlerts::send('Agent imported: '.$name.'.', $id);
            }
        });

        fclose($handle);

        if ($credentials === []) {
            return back()->with('error', "No agents were imported. {$skipped} row(s) were skipped.");
        }

        ActivityAlerts::send(count($credentials)." agents imported; {$skipped} row(s) skipped.");

        return response()->streamDownload(function () use ($credentials): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['name', 'email', 'temporary_password']);
            foreach ($credentials as $credential) {
                fputcsv($stream, $credential);
            }
            fclose($stream);
        }, 'agent-temporary-credentials-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
