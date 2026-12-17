<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * For master tables that use a boolean `deleted` column instead of deleted_at.
 */
trait HasDeletedFlag
{
    public function initializeHasDeletedFlag(): void
    {
        $this->mergeCasts(['deleted' => 'boolean']);
    }

    /** Only rows not marked as deleted. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('deleted'), false);
    }

    /** Mark as deleted (keeps the row so old references stay readable). */
    public function markDeleted(): bool
    {
        return $this->forceFill(['deleted' => true])->save();
    }
}
