<?php

namespace App\Models\Concerns;

use App\Support\BlindIndex;

/**
 * Keeps `*_hash` blind-index columns in sync with their encrypted source
 * attributes whenever a model is saved.
 *
 * Models declare the mapping with {@see blindIndexMap()} and may override
 * {@see blindIndexDigest()} when a field needs special normalisation
 * (e.g. phone numbers, which should be indexed by digits only).
 */
trait HasBlindIndexes
{
    public static function bootHasBlindIndexes(): void
    {
        static::saving(function ($model): void {
            foreach ($model->blindIndexMap() as $source => $hashColumn) {
                if (! $model->isDirty($source)) {
                    continue;
                }

                $model->setAttribute(
                    $hashColumn,
                    $model->blindIndexDigest($source, $model->getAttribute($source))
                );
            }
        });
    }

    /**
     * Map of encrypted source attribute => companion hash column.
     *
     * @return array<string, string>
     */
    protected function blindIndexMap(): array
    {
        return [];
    }

    protected function blindIndexDigest(string $source, mixed $value): ?string
    {
        return BlindIndex::hash(is_scalar($value) ? (string) $value : null);
    }
}
