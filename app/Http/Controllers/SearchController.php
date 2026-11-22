<?php

namespace App\Http\Controllers;

use App\Models\Issuance;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Looks for a title across every category (at least two characters, as in the
 * legacy search), newest first.
 */
class SearchController extends Controller
{
    public const MINIMUM_LENGTH = 2;

    public function __invoke(Request $request): Response
    {
        $q = trim((string) $request->query('search', ''));
        $searched = mb_strlen($q) >= self::MINIMUM_LENGTH;

        $results = $searched
            ? Issuance::query()->titled($q)->orderByDesc('issued_on')->orderByDesc('id')->paginate(25)->withQueryString()
                ->through(fn (Issuance $issuance) => [
                    'id' => $issuance->id,
                    'title' => $issuance->title,
                    'issued_on_display' => $issuance->issued_on->format('F j, Y'),
                    'category' => $issuance->category->label(),
                    'category_path' => $issuance->category->path(),
                ])
            : null;

        return Inertia::render('Search', [
            'q' => $q,
            'searched' => $searched,
            'results' => $results,
            'minimum' => self::MINIMUM_LENGTH,
        ]);
    }
}
