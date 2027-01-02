<?php

namespace App\Models;

use App\Enums\BacklogItemStatus;
use Database\Factories\BoardColumnFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'project_id',
    'status',
    'wip_limit',
])]
class BoardColumn extends Model
{
    /** @use HasFactory<BoardColumnFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BacklogItemStatus::class,
            'wip_limit' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function wipState(int $cardCount): string
    {
        if ($this->wip_limit === null) {
            return 'under';
        }

        if ($cardCount > $this->wip_limit) {
            return 'over_limit';
        }

        if ($cardCount === $this->wip_limit) {
            return 'at_limit';
        }

        return 'under';
    }
}
