<?php

namespace App\Models;

use App\Enums\IssuanceCategory;
use Database\Factories\IssuanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An office issuance (a regional office order or memorandum, a policy, ...) and
 * its PDF, a private file served through the app. Legacy `rood_orders`.
 * Deleted rows are kept for 30 days (`rooms:purge-deleted`), as in the legacy app.
 */
#[Fillable(['category', 'title', 'issued_on', 'file_path', 'created_by', 'updated_by', 'deleted_by'])]
class Issuance extends Model
{
    /** @use HasFactory<IssuanceFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => IssuanceCategory::class,
            'issued_on' => 'date',
        ];
    }

    /**
     * Rows whose title contains the text, with LIKE wildcards taken literally.
     *
     * @param  Builder<Issuance>  $query
     */
    public function scopeTitled(Builder $query, string $text): void
    {
        $query->whereRaw("title like ? escape '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text).'%']);
    }

    /**
     * Rows issued in a calendar year (a range, so the date index is used).
     *
     * @param  Builder<Issuance>  $query
     */
    public function scopeIssuedIn(Builder $query, int $year): void
    {
        $query->where('issued_on', '>=', sprintf('%04d-01-01', $year))
            ->where('issued_on', '<', sprintf('%04d-01-01', $year + 1));
    }
}
