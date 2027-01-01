<?php

namespace App\Models;

use App\Enums\Criticality;
use App\Enums\Profile;
use App\Enums\ProjectStatus;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'key',
    'name',
    'objective',
    'team_size',
    'duration_weeks',
    'external_customer',
    'has_signed_contract',
    'criticality',
    'suggested_profile',
    'profile',
    'profile_overridden',
    'status',
    'owner_id',
    'item_sequence',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'team_size' => 'integer',
            'duration_weeks' => 'integer',
            'external_customer' => 'boolean',
            'has_signed_contract' => 'boolean',
            'criticality' => Criticality::class,
            'suggested_profile' => Profile::class,
            'profile' => Profile::class,
            'profile_overridden' => 'boolean',
            'status' => ProjectStatus::class,
            'item_sequence' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_user')
            ->withPivot('project_role')
            ->withTimestamps();
    }

    /**
     * @return HasMany<BacklogItem, $this>
     */
    public function backlogItems(): HasMany
    {
        return $this->hasMany(BacklogItem::class);
    }

    /**
     * @return HasMany<BoardColumn, $this>
     */
    public function boardColumns(): HasMany
    {
        return $this->hasMany(BoardColumn::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin() || $user->isPm()) {
            return $query;
        }

        return $query->where(function (Builder $subQuery) use ($user): void {
            $subQuery->where('owner_id', $user->id)
                ->orWhereHas('users', function (Builder $userQuery) use ($user): void {
                    $userQuery->whereKey($user->id);
                });
        });
    }

    public function isLite(): bool
    {
        return $this->profile->hidesSprints();
    }

    public function isDraft(): bool
    {
        return $this->status === ProjectStatus::Draft;
    }

    public function isActive(): bool
    {
        return $this->status === ProjectStatus::Active;
    }
}
