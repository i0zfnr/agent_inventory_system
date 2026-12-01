<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'must_change_password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::created(function (User $user): void {
            if ($user->role !== 'agent' || $user->agent_category_id || ! DB::getSchemaBuilder()->hasColumn('agent_categories', 'is_default')) return;
            $id = DB::table('agent_categories')->where('is_default', true)->value('id');
            if (! $id) return;
            $user->forceFill(['agent_category_id' => $id])->saveQuietly();
            if (DB::getSchemaBuilder()->hasTable('agent_category_history')) {
                DB::table('agent_category_history')->insert(['agent_id' => $user->id, 'from_category_id' => null, 'to_category_id' => $id, 'change_type' => 'default_assignment', 'reason' => 'Default category assigned on Agent creation.', 'created_at' => now()]);
            }
        });
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    public function isAgent(): bool
    {
        return $this->role === 'agent';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }
}
