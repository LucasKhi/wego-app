<?php

namespace App\Models;

use App\Casts\UserRoleCast;
use App\Enums\UserGender;
use App\Enums\UserRole;
use App\Services\EmailVerificationCodeService;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => UserRole::USER->value,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'birth_date',
        'gender',
        'role',
        'organization_name',
        'is_verified',
        'notify_rides',
        'quiet_weekends',
        'hide_photo_until_confirmed',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'birth_date' => 'date:Y-m-d',
            'gender' => UserGender::class,
            'password' => 'hashed',
            'role' => UserRoleCast::class,
            'is_verified' => 'boolean',
            'rating_avg' => 'float',
            'trips_count' => 'integer',
            'notify_rides' => 'boolean',
            'quiet_weekends' => 'boolean',
            'hide_photo_until_confirmed' => 'boolean',
        ];
    }

    public function hasRegisteredVehicle(): bool
    {
        return $this->relationLoaded('vehicles')
            ? $this->vehicles->isNotEmpty()
            : $this->vehicles()->exists();
    }

    public function canUseWomenOnlyFilter(): bool
    {
        return $this->gender !== UserGender::MALE;
    }

    public function isFemale(): bool
    {
        return $this->gender === UserGender::FEMALE;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::ADMIN;
    }

    public function isStandardUser(): bool
    {
        return ($this->role ?? UserRole::USER) === UserRole::USER;
    }

    public function hasRole(UserRole|string ...$roles): bool
    {
        $currentRole = strtoupper((string) ($this->role?->value ?? UserRole::USER->value));

        foreach ($roles as $role) {
            $expected = strtoupper($role instanceof UserRole ? $role->value : trim($role));

            if ($expected !== '' && $currentRole === $expected) {
                return true;
            }
        }

        return false;
    }

    public function sendEmailVerificationNotification(): void
    {
        app(EmailVerificationCodeService::class)->issueAndSend($this);
    }

    public function emailVerificationCodes(): HasMany
    {
        return $this->hasMany(EmailVerificationCode::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function routines(): HasMany
    {
        return $this->hasMany(Routine::class);
    }

    public function receivedReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewed_user_id');
    }

    public function givenReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function incidentReports(): HasMany
    {
        return $this->hasMany(IncidentReport::class, 'reporter_id');
    }

    public function idempotencyKeys(): HasMany
    {
        return $this->hasMany(IdempotencyKey::class);
    }
}
