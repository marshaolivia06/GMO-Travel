<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait Blameable
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /**
     * @return array<string, string|null>
     */
    public function auditTrail(): array
    {
        return [
            'created_at' => $this->stampedAt('created_at'),
            'created_by' => $this->stampedBy('creator'),
            'updated_at' => $this->stampedAt('updated_at'),
            'updated_by' => $this->stampedBy('updater'),
            'deleted_at' => $this->stampedAt('deleted_at'),
            'deleted_by' => $this->stampedBy('deleter'),
        ];
    }

    private function stampedAt(string $column): ?string
    {
        if (! array_key_exists($column, $this->getAttributes())) {
            return null;
        }

        $value = $this->getAttribute($column);

        return $value instanceof DateTimeInterface ? $value->format(DateTimeInterface::ATOM) : null;
    }

    private function stampedBy(string $relation): ?string
    {
        if (! $this->relationLoaded($relation)) {
            return null;
        }

        $actor = $this->getRelation($relation);

        return $actor instanceof User ? $actor->name : null;
    }
}
