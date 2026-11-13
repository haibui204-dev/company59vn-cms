<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'user';
    protected $primaryKey = 'user_id';
    protected $fillable = [
        'username',
        'password',
        'email',
        'fullname',
        'role',
        'status',
        'last_login',
        'remember_token',
        'must_change_password',
    ];
    protected $hidden = ['password', 'remember_token', 'mfa_secret', 'mfa_recovery_codes'];
    protected $casts = [
        'last_login'             => 'datetime',
        'mfa_enabled_at'         => 'datetime',
        'mfa_secret'             => 'encrypted',
        'mfa_recovery_codes'     => 'array',
        'mfa_last_used_step'     => 'integer',
        'must_change_password'   => 'boolean',
        'session_version'        => 'integer',
    ];

    /**
     * Decrypt failure (for example after an APP_KEY rotation) must not turn a
     * login into a 500. Treat an unreadable secret as "MFA not usable" and
     * require re-enrolment / an admin reset.
     */
    public function mfaSecret(): ?string
    {
        try {
            $secret = $this->getAttribute('mfa_secret');
        } catch (\Throwable $e) {
            return null;
        }

        return is_string($secret) && $secret !== '' ? $secret : null;
    }

    /**
     * Enrolled accounts always require a challenge, even if the policy flag is
     * later turned off: an existing second factor must never be silently
     * bypassed. While the flag is on, accounts that have not enrolled yet are
     * also required to complete first-login enrolment.
     *
     * This is checked separately from hasMfaEnabled() so a corrupt/unreadable
     * secret fails closed instead of silently bypassing the second factor.
     */
    public function requiresMfa(): bool
    {
        return $this->mfa_enabled_at !== null || (bool) config('mfa.enabled', false);
    }

    public function hasMfaEnabled(): bool
    {
        return $this->requiresMfa() && $this->mfaSecret() !== null;
    }

    /**
     * True when this is the only superadmin row, active or disabled.
     */
    public function isLastSuperadmin(): bool
    {
        if ((string) $this->role !== 'superadmin') {
            return false;
        }

        return ! static::query()
            ->where('role', 'superadmin')
            ->where('user_id', '!=', $this->user_id)
            ->exists();
    }

    /**
     * True when this is the only *active* superadmin. A disabled superadmin
     * row is a break-glass record, but it cannot administer the panel, so
     * removing the last active one would lock everyone out.
     */
    public function isLastActiveSuperadmin(): bool
    {
        if ((string) $this->role !== 'superadmin' || (int) $this->status !== 1) {
            return false;
        }

        return ! static::query()
            ->where('role', 'superadmin')
            ->where('status', 1)
            ->where('user_id', '!=', $this->user_id)
            ->exists();
    }

    /**
     * Rotate the value checked by AuthenticateSession so every existing
     * session for this user is rejected on its next request.
     */
    public function revokeSessions(): void
    {
        $this->forceFill([
            'session_version' => ((int) $this->session_version) + 1,
            'remember_token'  => Str::random(60),
        ])->save();
    }
}
