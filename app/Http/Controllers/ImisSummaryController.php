<?php

namespace App\Http\Controllers;

use App\Enums\IssuanceCategory;
use App\Models\Issuance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ROOMS's summary for the IMIS Executive Dashboard: totals only, in the IMIS
 * summary feed format (version 1, ../new-imis docs/executive-feed.md). IMIS
 * calls it every 30 minutes with the key generated in IMIS as a bearer
 * token (IMIS_FEED_KEY). The figures are starters until management agrees
 * which ones to track.
 */
class ImisSummaryController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $key = (string) config('services.imis.feed_key');
        abort_if($key === '', 404);
        abort_unless(hash_equals($key, (string) $request->bearerToken()), 401);

        return response()->json([
            'version' => 1,
            'generated_at' => now()->toIso8601String(),
            'metrics' => [
                [
                    'key' => 'issuances.total',
                    'label' => 'Total issuances',
                    'value' => Issuance::query()->count(),
                    'unit' => 'count',
                ],
                [
                    'key' => 'issuances.issued_year',
                    'label' => 'Issuances issued this year',
                    'value' => Issuance::query()->issuedIn(now()->year)->count(),
                    'unit' => 'count',
                    'period' => (string) now()->year,
                    'breakdown' => $this->byCategory(now()->year),
                ],
            ],
        ]);
    }

    /**
     * @return list<array{label: string, value: int}>
     */
    private function byCategory(int $year): array
    {
        // `toBase()`: a plain query, not Eloquent-cast, so pluck's keys are
        // the raw column values IMIS can safely count by.
        $totals = Issuance::query()->issuedIn($year)->toBase()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return array_map(fn (IssuanceCategory $category) => [
            'label' => $category->label(),
            'value' => (int) ($totals[$category->value] ?? 0),
        ], IssuanceCategory::cases());
    }
}
