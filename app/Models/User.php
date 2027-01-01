<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_PM = 'project_manager';

    public const ROLE_PRODUCT_OWNER = 'product_owner';

    public const ROLE_DEVELOPER = 'developer';

    public const ROLE_QA = 'qa';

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
            'role' => 'string',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPm(): bool
    {
        return $this->role === self::ROLE_PM;
    }

    public function isProductOwner(): bool
    {
        return $this->role === self::ROLE_PRODUCT_OWNER;
    }

    public function isDeveloper(): bool
    {
        return $this->role === self::ROLE_DEVELOPER;
    }

    public function isQa(): bool
    {
        return $this->role === self::ROLE_QA;
    }

    public function canCreateProjects(): bool
    {
        return $this->isAdmin() || $this->isPm();
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function ownedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'owner_id');
    }

    /**
     * @return BelongsToMany<Project, $this>
     */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_user')
            ->withPivot('project_role')
            ->withTimestamps();
    }

    /**
     * @return HasMany<BacklogItem, $this>
     */
    public function assignedBacklogItems(): HasMany
    {
        return $this->hasMany(BacklogItem::class, 'assignee_id');
    }

    /**
     * @return HasMany<BacklogItem, $this>
     */
    public function blockedBacklogItems(): HasMany
    {
        return $this->hasMany(BacklogItem::class, 'blocked_owner_id');
    }

    public function canManageBacklog(): bool
    {
        return $this->isAdmin() || $this->isPm() || $this->isProductOwner();
    }
}
