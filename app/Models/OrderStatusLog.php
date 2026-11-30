<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property OrderStatus|null $status_lama
 * @property OrderStatus $status_baru
 * @property int|null $user_id
 * @property string $actor_type
 */
#[Fillable(['order_id', 'user_id', 'actor_type', 'status_lama', 'status_baru'])]
class OrderStatusLog extends Model
{
    /**
     * Log bersifat append-only, tanpa kolom updated_at.
     */
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'user_id' => 'integer',
            'status_lama' => OrderStatus::class,
            'status_baru' => OrderStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
