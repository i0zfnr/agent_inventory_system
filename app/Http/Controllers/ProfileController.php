<?php

namespace App\Http\Controllers;

use App\ActivityAlerts;
use App\OrderAccess;
use App\Services\AgentCategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function storePicture(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'profile_picture' => ['required', 'file', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $user = auth()->user();
        $oldPath = DB::table('users')->where('id', $user->id)->value('profile_picture_path');
        $newPath = $request->file('profile_picture')->store('profile-pictures', 'public');

        try {
            DB::table('users')->where('id', $user->id)->update(['profile_picture_path' => $newPath, 'updated_at' => now()]);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($newPath);
            throw $exception;
        }

        $this->deleteOwnedPicture($oldPath);

        if ($request->expectsJson() && $user->role === 'agent') {
            return response()->json([
                'message' => 'Profile picture updated.',
                'url' => Storage::disk('public')->url($newPath),
            ]);
        }

        return back()->with('success', 'Profile picture updated.');
    }

    public function removePicture(Request $request): RedirectResponse|JsonResponse
    {
        $user = auth()->user();
        $oldPath = DB::table('users')->where('id', $user->id)->value('profile_picture_path');
        DB::table('users')->where('id', $user->id)->update(['profile_picture_path' => null, 'updated_at' => now()]);
        $this->deleteOwnedPicture($oldPath);

        if ($request->expectsJson() && $user->role === 'agent') {
            return response()->json(['message' => 'Profile picture removed.', 'url' => null]);
        }

        return back()->with('success', 'Profile picture removed.');
    }

    private function deleteOwnedPicture(?string $path): void
    {
        if ($path && str_starts_with($path, 'profile-pictures/') && ! str_contains($path, '..')) {
            Storage::disk('public')->delete($path);
        }
    }

    public function index(Request $request): View
    {
        $query = DB::table('users')->where('role', 'agent');
        if (auth()->user()->role === 'staff') {
            $query->whereIn('id', OrderAccess::scope(DB::table('orders'))->select('orders.user_id'));
        }
        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->string('search').'%');
        }

        return view('agent.profiles', ['agents' => $query->orderBy('name')->paginate(15)]);
    }

    public function show(?int $id = null): View
    {
        $profile = $this->profile($id);

        return view('agent.profile', [
            'profile' => $profile,
            'categories' => DB::table('agent_categories')->orderBy('level')->get(),
            'categoryHistory' => auth()->user()->role === 'admin' && $profile->role === 'agent' ? DB::table('agent_category_history')->leftJoin('agent_categories as old_category', 'old_category.id', '=', 'agent_category_history.from_category_id')->join('agent_categories as new_category', 'new_category.id', '=', 'agent_category_history.to_category_id')->leftJoin('users as actor', 'actor.id', '=', 'agent_category_history.changed_by')->where('agent_category_history.agent_id', $profile->id)->select('agent_category_history.*', 'old_category.name as from_name', 'new_category.name as to_name', 'actor.name as changed_by_name')->orderByDesc('agent_category_history.id')->limit(20)->get() : collect(),
            'consultants' => DB::table('consultants')->where('status', 'active')->orderBy('name')->get(),
            'editable' => $profile->id === auth()->id() || auth()->user()->role === 'admin',
        ]);
    }

    private function profile(?int $id): object
    {
        if ($id === null) {
            return DB::table('users')->find(auth()->id());
        }
        abort_unless(in_array(auth()->user()->role, ['admin', 'staff'], true), 403);
        $query = DB::table('users')->where('role', 'agent')->where('id', $id);
        if (auth()->user()->role === 'staff') {
            $query->whereIn('id', OrderAccess::scope(DB::table('orders'))->select('orders.user_id'));
        }
        $profile = $query->first();
        abort_unless($profile, 404);

        return $profile;
    }

    public function update(Request $request, ?int $id = null): RedirectResponse
    {
        $profile = $this->profile($id);
        abort_unless($profile->id === auth()->id() || auth()->user()->role === 'admin', 403);
        $rules = [
            'name' => 'required|string|max:100',
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users')->ignore($profile->id)],
            'phone' => 'nullable|string|max:30', 'address' => 'nullable|string|max:1000',
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];
        if ($profile->id === auth()->id() && $request->filled('password')) {
            $rules['current_password'] = 'required|current_password';
        }
        if (auth()->user()->role === 'admin' && $profile->role === 'agent') {
            $rules['agent_category_id'] = ['required', Rule::exists('agent_categories', 'id')->whereNull('deleted_at')];
            $rules['consultant_id'] = 'nullable|exists:consultants,id';
        }
        $data = $request->validate($rules);
        unset($data['current_password']);
        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
            $data['must_change_password'] = false;
        } else {
            unset($data['password']);
        }
        if ($profile->email !== $data['email']) {
            $data['email_verified_at'] = null;
        }
        DB::transaction(function () use ($profile, $data): void {
            if (auth()->user()->role === 'admin' && $profile->role === 'agent' && isset($data['agent_category_id']) && (int) $profile->agent_category_id !== (int) $data['agent_category_id']) {
                app(AgentCategoryService::class)->assign((int) $profile->id, (int) $data['agent_category_id'], 'manual', auth()->id(), 'Changed manually by Admin from Manage Agent Profile.');
                unset($data['agent_category_id']);
            }
            DB::table('users')->where('id', $profile->id)->update($data + ['updated_at' => now()]);
            ActivityAlerts::send('Profile updated for '.$profile->name.'.', $profile->id);
        });

        return back()->with('success', 'Profile saved.');
    }
}
