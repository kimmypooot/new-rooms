<?php

namespace App\Http\Controllers;

use App\Enums\IssuanceCategory;
use App\Models\Issuance;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The staff landing page: how many issuances each category holds, and the
 * latest ones added.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $counts = Issuance::query()->selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category');

        $categories = array_map(fn (IssuanceCategory $category) => [
            'label' => $category->label(),
            'icon' => $category->icon(),
            'href' => $category->path(),
            'count' => (int) ($counts[$category->value] ?? 0),
        ], IssuanceCategory::cases());

        $recent = Issuance::query()->orderByDesc('id')->limit(8)->get()->map(fn (Issuance $issuance) => [
            'id' => $issuance->id,
            'title' => $issuance->title,
            'issued_on_display' => $issuance->issued_on->format('F j, Y'),
            'category' => $issuance->category->label(),
            'category_path' => $issuance->category->path(),
        ]);

        return Inertia::render('Dashboard', [
            'generatedAt' => now()->toIso8601String(),
            'categories' => $categories,
            'total' => (int) $counts->sum(),
            'recent' => $recent,
        ]);
    }
}
