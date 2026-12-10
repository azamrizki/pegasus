<?php

namespace App\Models;

use App\Traits\LogsActivity;
use App\Traits\SerializesDates;
use Carbon\CarbonImmutable;
use Database\Factories\OperatorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * An account that signs in to the dashboard.
 *
 * @property int $id
 * @property string $username
 * @property string $password
 * @property string|null $fullname
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $pin
 * @property int $login_attempt
 * @property string $status
 * @property bool $active
 * @property bool $blocked
 * @property string|null $blocked_reason
 * @property CarbonImmutable|null $last_login
 * @property CarbonImmutable|null $last_seen
 * @property bool $can_update
 * @property bool $can_delete
 * @property string|null $totp_secret
 * @property bool $totp_enabled
 * @property CarbonImmutable|null $totp_confirmed_at
 * @property list<string>|null $totp_recovery_codes
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable([
    'username',
    'password',
    'fullname',
    'email',
    'phone',
    'pin',
    'login_attempt',
    'status',
    'active',
    'blocked',
    'blocked_reason',
    'last_login',
    'last_seen',
    'can_update',
    'can_delete',
])]
#[Hidden(['password', 'pin', 'remember_token', 'totp_secret', 'totp_recovery_codes'])]
class Operator extends Authenticatable
{
    /** @use HasFactory<OperatorFactory> */
    use HasFactory, HasRoles, LogsActivity, Notifiable, SerializesDates, SoftDeletes;

    /** Failed sign-in attempts (password and 2FA combined) allowed before the account is blocked. */
    public const MAX_LOGIN_ATTEMPTS = 5;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'pin' => 'hashed',
            'active' => 'boolean',
            'blocked' => 'boolean',
            'can_update' => 'boolean',
            'can_delete' => 'boolean',
            'last_login' => 'datetime',
            'last_seen' => 'datetime',
            'totp_secret' => 'encrypted',
            'totp_recovery_codes' => 'encrypted:array',
            'totp_enabled' => 'boolean',
            'totp_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Preferences (theme, locale, ...) stored as key/value rows.
     *
     * @return HasMany<OperatorPreference, $this>
     */
    public function operatorPreferences(): HasMany
    {
        return $this->hasMany(OperatorPreference::class);
    }

    /**
     * Operators that may sign in: active and not blocked.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('active', true)->where('blocked', false);
    }

    /**
     * Match the search term against the name, username and email.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function search(Builder $query, ?string $search): void
    {
        if (! $search) {
            return;
        }

        $query->where(function (Builder $query) use ($search): void {
            $query->whereLike('fullname', "%{$search}%")
                ->orWhereLike('username', "%{$search}%")
                ->orWhereLike('email', "%{$search}%");
        });
    }
}
