<?php

namespace App\Models;

use App\Enums\BacklogItemStatus;
use Database\Factories\ItemStatusHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'backlog_item_id',
    'from_status',
    'to_status',
    'changed_by',
    'note',
    'changed_at',
])]
class ItemStatusHistory extends Model
{
    /** @use HasFactory<ItemStatusHistoryFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => BacklogItemStatus::class,
            'to_status' => BacklogItemStatus::class,
            'changed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<BacklogItem, $this>
     */
    public function backlogItem(): BelongsTo
    {
        return $this->belongsTo(BacklogItem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
