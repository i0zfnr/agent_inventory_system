<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class AgentCategoryService
{
    public function defaultId(): int
    {
        return (int) DB::table('agent_categories')->where('is_default', true)->whereNull('deleted_at')->value('id');
    }

    public function assign(User|int $agent, int $categoryId, string $type, ?int $changedBy = null, ?string $reason = null): bool
    {
        $agentId = $agent instanceof User ? $agent->id : $agent;
        $user = DB::table('users')->where('id', $agentId)->where('role', 'agent')->lockForUpdate()->first();
        $category = DB::table('agent_categories')->whereNull('deleted_at')->find($categoryId);
        if (! $user || ! $category || (int) $user->agent_category_id === $categoryId) return false;
        DB::table('users')->where('id', $agentId)->update(['agent_category_id' => $categoryId, 'updated_at' => now()]);
        DB::table('agent_category_history')->insert([
            'agent_id' => $agentId, 'from_category_id' => $user->agent_category_id, 'to_category_id' => $categoryId,
            'change_type' => $type, 'changed_by' => $changedBy, 'reason' => $reason, 'created_at' => now(),
        ]);
        return true;
    }

    public function recordInitial(int $agentId, int $categoryId, string $type, ?int $changedBy = null, ?string $reason = null): void
    {
        DB::table('agent_category_history')->insert(['agent_id' => $agentId, 'from_category_id' => null, 'to_category_id' => $categoryId, 'change_type' => $type, 'changed_by' => $changedBy, 'reason' => $reason, 'created_at' => now()]);
    }

    public function metrics(int $agentId): array
    {
        $user = DB::table('users')->where('id', $agentId)->first();
        $orders = DB::table('orders')->where('user_id', $agentId);
        $total = (clone $orders)->whereIn('status', ['pending', 'processing', 'shipped', 'out_for_delivery', 'completed', 'cancelled'])->count();
        $cancelled = (clone $orders)->where('status', 'cancelled')->count();
        $purchase = DB::table('payments')->join('orders', 'orders.id', '=', 'payments.order_id')
            ->where('orders.user_id', $agentId)->where('orders.status', '!=', 'cancelled')->where('payments.status', 'confirmed')
            ->sum(DB::raw('CASE WHEN payments.amount > payments.refunded_amount THEN payments.amount - payments.refunded_amount ELSE 0 END'));
        return [
            'completed_orders' => (int) (clone $orders)->where('status', 'completed')->count(),
            'purchase_amount' => (float) $purchase,
            'account_age_days' => $user ? max(0, \Illuminate\Support\Carbon::parse($user->created_at)->startOfDay()->diffInDays(today())) : 0,
            'cancellation_rate' => $total ? ($cancelled / $total) * 100 : 0.0,
            'good_paylater_standing' => ! DB::table('orders')->where('user_id', $agentId)->where('payment_method', 'paylater')
                ->where('paylater_status', 'approved')->whereDate('payment_due_date', '<', today())
                ->whereIn('payment_status', ['unpaid', 'partial'])->exists(),
        ];
    }

    public function evaluate(int|User $agent): ?string
    {
        $agentId = $agent instanceof User ? $agent->id : $agent;
        return DB::transaction(function () use ($agentId): ?string {
            $user = DB::table('users')->where('id', $agentId)->where('role', 'agent')->lockForUpdate()->first();
            if (! $user) return null;
            $current = DB::table('agent_categories')->whereNull('deleted_at')->find($user->agent_category_id) ?? DB::table('agent_categories')->where('is_default', true)->whereNull('deleted_at')->first();
            if (! $current) return null;
            $metrics = $this->metrics($agentId);
            $candidates = DB::table('agent_categories')->whereNull('deleted_at')->where('level', '>', $current->level)->where('automatic_promotion_enabled', true)->orderBy('level')->get();
            $qualifying = null;
            foreach ($candidates as $category) {
                $configured = false; $passes = true;
                foreach (['minimum_completed_orders' => 'completed_orders', 'minimum_purchase_amount' => 'purchase_amount', 'minimum_account_age_days' => 'account_age_days'] as $rule => $metric) {
                    if ($category->$rule !== null) { $configured = true; $passes = $passes && $metrics[$metric] >= $category->$rule; }
                }
                if ($category->maximum_cancellation_rate !== null) { $configured = true; $passes = $passes && $metrics['cancellation_rate'] <= $category->maximum_cancellation_rate; }
                if ($category->require_good_paylater_standing) { $configured = true; $passes = $passes && $metrics['good_paylater_standing']; }
                if ($configured && $passes) $qualifying = $category;
            }
            if (! $qualifying || (int) $qualifying->id === (int) $user->agent_category_id) return null;
            $this->assign($agentId, (int) $qualifying->id, 'automatic', null, 'All configured automatic promotion requirements were met.');
            return $qualifying->name;
        }, 3);
    }

    public function overview(User $agent): array
    {
        $current = DB::table('agent_categories')->whereNull('deleted_at')->find($agent->agent_category_id) ?? DB::table('agent_categories')->where('is_default', true)->whereNull('deleted_at')->first();
        $next = DB::table('agent_categories')->whereNull('deleted_at')->where('level', '>', $current?->level ?? 0)->where('automatic_promotion_enabled', true)->orderBy('level')->first();
        $manualNext = $next ? null : DB::table('agent_categories')->whereNull('deleted_at')->where('level', '>', $current?->level ?? 0)->orderBy('level')->first();
        $metrics = $this->metrics($agent->id);
        $requirements = [];
        if ($next) {
            $map = ['minimum_completed_orders' => ['Completed orders', 'completed_orders'], 'minimum_purchase_amount' => ['Purchase amount', 'purchase_amount'], 'minimum_account_age_days' => ['Account age', 'account_age_days'], 'maximum_cancellation_rate' => ['Cancellation rate', 'cancellation_rate']];
            foreach ($map as $field => [$label, $key]) if ($next->$field !== null) $requirements[] = ['label' => $label, 'value' => $metrics[$key], 'target' => (float) $next->$field, 'lower' => $field === 'maximum_cancellation_rate'];
            if ($next->require_good_paylater_standing) $requirements[] = ['label' => 'PayLater standing', 'value' => $metrics['good_paylater_standing'] ? 'Good' : 'Needs attention', 'target' => 'Good', 'lower' => false, 'boolean' => true];
        }
        $qualified = $next && $requirements !== [];
        foreach ($requirements as $requirement) {
            if (! empty($requirement['boolean'])) $qualified = $qualified && $requirement['value'] === $requirement['target'];
            elseif ($requirement['lower']) $qualified = $qualified && $requirement['value'] <= $requirement['target'];
            else $qualified = $qualified && $requirement['value'] >= $requirement['target'];
        }
        return ['current' => $current, 'next' => $next, 'manual_next' => $manualNext, 'requirements' => $requirements, 'qualified' => (bool) $qualified];
    }
}
