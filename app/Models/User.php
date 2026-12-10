<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'name',
        'username',
        'nim',
        'phone',
        'email',
        'password',
        'type',
        'position',
        'unit_id',
        'is_active',
        'can_be_pic',
        'face_descriptor',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'face_descriptor',
    ];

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
            'is_active' => 'boolean',
            'can_be_pic' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Free unique username/email so a soft-deleted account doesn't block re-creating it.
        static::softDeleted(function (User $user): void {
            $user->forceFill(['username' => null, 'email' => null])->saveQuietly();
        });
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function presences()
    {
        return $this->hasMany(Presence::class);
    }

    public function overtimes()
    {
        return $this->hasMany(Overtime::class);
    }

    public function overtimeTransfers()
    {
        return $this->hasMany(OvertimeTransfer::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class, 'user_id');
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assigned_to');
    }

    public function collaboratingTickets(): BelongsToMany
    {
        return $this->belongsToMany(Ticket::class, 'ticket_assignees')
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    public function preferredServices(): HasMany
    {
        return $this->hasMany(ServiceCatalog::class, 'preferred_pic_id');
    }

    /**
     * Determine whether the user is staff or unit head in the ticketing domain.
     */
    public function isTicketingStaff(): bool
    {
        return $this->hasAnyRole(['super-admin', 'staff', 'student-staff', 'unit-head'])
            || $this->type === 'Staf';
    }

    /**
     * Determine whether the user is eligible to be assigned as a ticket PIC.
     */
    public function canBeTicketPic(): bool
    {
        return (bool) $this->is_active
            && (bool) ($this->can_be_pic ?? true)
            && $this->isTicketingStaff();
    }
}
