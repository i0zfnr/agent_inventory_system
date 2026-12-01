<?php

namespace App\Http\Controllers;

use App\ActivityAlerts;
use App\Services\AgentCategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AgentCategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories', ['categories' => DB::table('agent_categories')->whereNull('agent_categories.deleted_at')->leftJoin('users', function ($join): void { $join->on('users.agent_category_id', '=', 'agent_categories.id')->where('users.role', '=', 'agent'); })
            ->select('agent_categories.*')->selectRaw('COUNT(users.id) as agents_count')->groupBy('agent_categories.id')->orderBy('agent_categories.level')->paginate(50)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        abort_if($data['level'] < 2, 422, 'Level 1 is reserved for Regular Agent.');
        DB::transaction(function () use ($data): void {
            DB::table('agent_categories')->insert($data + ['is_default' => false, 'created_at' => now(), 'updated_at' => now()]);
            ActivityAlerts::send('Agent category created: '.$data['name'].'.');
        });
        return back()->with('success', 'Category created.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $category = DB::table('agent_categories')->whereNull('deleted_at')->find($id); abort_unless($category, 404);
        $data = $this->validated($request, $id);
        if ($category->is_default) {
            if ($data['level'] !== 1) throw ValidationException::withMessages(['level' => 'Regular Agent must remain at level 1.']);
            $data['name'] = 'Regular Agent'; $data['automatic_promotion_enabled'] = false;
        } elseif ($data['level'] < 2) throw ValidationException::withMessages(['level' => 'Levels above the system default must be at least 2.']);
        DB::transaction(function () use ($data, $id): void {
            DB::table('agent_categories')->where('id', $id)->update($data + ['updated_at' => now()]);
            ActivityAlerts::send('Agent category updated: '.$data['name'].'.');
        });
        return back()->with('success', 'Category updated.');
    }

    private function validated(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('agent_categories', 'name')->ignore($id)],
            'description' => 'nullable|string|max:255', 'level' => ['required', 'integer', 'min:1', 'max:100000', Rule::unique('agent_categories', 'level')->ignore($id)],
            'automatic_promotion_enabled' => 'sometimes|boolean', 'minimum_completed_orders' => 'nullable|integer|min:0',
            'minimum_purchase_amount' => 'nullable|numeric|min:0|max:9999999999.99', 'minimum_account_age_days' => 'nullable|integer|min:0',
            'maximum_cancellation_rate' => 'nullable|numeric|min:0|max:100', 'require_good_paylater_standing' => 'sometimes|boolean',
        ]) + ['automatic_promotion_enabled' => $request->boolean('automatic_promotion_enabled'), 'require_good_paylater_standing' => $request->boolean('require_good_paylater_standing')];
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['replacement_category_id' => ['nullable', 'integer', Rule::exists('agent_categories', 'id')->whereNull('deleted_at')]]);
        DB::transaction(function () use ($id, $data): void {
            $category = DB::table('agent_categories')->whereNull('deleted_at')->where('id', $id)->lockForUpdate()->first(); abort_unless($category, 404);
            if ($category->is_default) throw ValidationException::withMessages(['category' => 'Regular Agent is the permanent system default and cannot be deleted.']);
            $fallback = (int) app(AgentCategoryService::class)->defaultId();
            $replacementId = (int) ($data['replacement_category_id'] ?? $fallback);
            if ($replacementId === $id || ! DB::table('agent_categories')->whereNull('deleted_at')->where('id', $replacementId)->exists()) {
                throw ValidationException::withMessages(['replacement_category_id' => 'Choose an active replacement category.']);
            }
            foreach (DB::table('users')->where('role', 'agent')->where('agent_category_id', $id)->pluck('id') as $agentId) {
                $isFallback = $replacementId === $fallback;
                app(AgentCategoryService::class)->assign((int) $agentId, $replacementId, $isFallback ? 'fallback' : 'manual', auth()->id(), $isFallback ? 'Category deleted; reassigned to Regular Agent.' : 'Category deleted; reassigned to Admin-selected category.');
            }
            DB::table('agent_categories')->where('id', $id)->update(['deleted_at' => now(), 'updated_at' => now()]);
            ActivityAlerts::send('Agent category deleted: '.$category->name.'.');
        }, 3);
        return back()->with('success', 'Category deleted; affected Agents were moved to Regular Agent.');
    }
}
