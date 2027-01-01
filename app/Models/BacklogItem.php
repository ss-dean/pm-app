<?php

namespace App\Models;

use App\Enums\BacklogItemPriority;
use App\Enums\BacklogItemStatus;
use App\Enums\BacklogItemType;
use Database\Factories\BacklogItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'project_id',
    'epic_id',
    'key',
    'type',
    'title',
    'description',
    'acceptance_criteria',
    'story_points',
    'priority',
    'assignee_id',
    'status',
    'position',
    'column_entered_at',
    'started_at',
    'done_at',
    'reopened_count',
    'blocked_reason',
    'blocked_owner_id',
    'blocked_since',
])]
class BacklogItem extends Model
{
    /** @use HasFactory<BacklogItemFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => BacklogItemType::class,
            'priority' => BacklogItemPriority::class,
            'status' => BacklogItemStatus::class,
            'story_points' => 'integer',
            'position' => 'integer',
            'reopened_count' => 'integer',
            'column_entered_at' => 'datetime',
            'started_at' => 'datetime',
            'done_at' => 'datetime',
            'blocked_since' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function epic(): BelongsTo
    {
        return $this->belongsTo(self::class, 'epic_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'epic_id')->orderBy('position')->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function blockedOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_owner_id');
    }

    /**
     * @return HasMany<ItemStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(ItemStatusHistory::class)
            ->orderByDesc('changed_at')
            ->orderByDesc('id');
    }

    public function isEpic(): bool
    {
        return $this->type === BacklogItemType::Epic;
    }

    public function isBlocked(): bool
    {
        return $this->blocked_since !== null;
    }

    public function isReopened(): bool
    {
        return $this->reopened_count > 0;
    }
}
