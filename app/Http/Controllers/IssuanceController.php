<?php

namespace App\Http\Controllers;

use App\Enums\IssuanceCategory;
use App\Http\Requests\IssuanceRequest;
use App\Models\AuditLog;
use App\Models\Issuance;
use App\Support\StoredFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The issuances of one category: everyone reads and opens the PDF, administrators
 * add, edit and delete. The PDFs are private files served through `file()`.
 */
class IssuanceController extends Controller
{
    public function index(Request $request, IssuanceCategory $category): Response
    {
        $search = trim((string) $request->query('search', ''));
        $year = (string) $request->query('year', '');

        $issuances = Issuance::query()
            ->where('category', $category)
            ->when($search !== '', fn ($query) => $query->titled($search))
            ->when(ctype_digit($year), fn ($query) => $query->issuedIn((int) $year))
            ->orderByDesc('issued_on')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Issuance $issuance) => [
                'id' => $issuance->id,
                'title' => $issuance->title,
                'issued_on' => $issuance->issued_on->toDateString(),
                'issued_on_display' => $issuance->issued_on->format('F j, Y'),
            ]);

        return Inertia::render('Issuances/Index', [
            'category' => ['slug' => $category->slug(), 'label' => $category->label(), 'description' => $category->description(), 'path' => $category->path()],
            'issuances' => $issuances,
            'filters' => ['search' => $search, 'year' => $year],
            'years' => Issuance::query()->where('category', $category)->orderByDesc('issued_on')->pluck('issued_on')->map(fn ($date) => $date->format('Y'))->unique()->values(),
        ]);
    }

    public function store(IssuanceRequest $request, IssuanceCategory $category): RedirectResponse
    {
        $data = $request->safe()->only(['title', 'issued_on']);

        $issuance = Issuance::create([
            ...$data,
            'category' => $category,
            'file_path' => $this->storePdf($request->file('file'), $category, $data['title'], $data['issued_on']),
            'created_by' => $request->user()->id,
        ]);

        AuditLog::record('rooms.issuance.created', $issuance, after: $data + ['category' => $category->value]);

        return back()->with('status', 'Issuance added.');
    }

    public function update(IssuanceRequest $request, Issuance $issuance): RedirectResponse
    {
        $data = $request->safe()->only(['title', 'issued_on']);
        $before = ['title' => $issuance->title, 'issued_on' => $issuance->issued_on->toDateString()];
        $attributes = [...$data, 'updated_by' => $request->user()->id];

        if ($request->hasFile('file')) {
            $attributes['file_path'] = $this->storePdf($request->file('file'), $issuance->category, $data['title'], $data['issued_on']);

            if (Storage::exists($issuance->file_path)) {
                Storage::delete($issuance->file_path);
            }
        }

        $issuance->update($attributes);
        AuditLog::record('rooms.issuance.updated', $issuance, before: $before, after: $data + ['file_replaced' => $request->hasFile('file')]);

        return back()->with('status', 'Issuance updated.');
    }

    /**
     * Soft delete: the row and its file are kept for 30 days (`rooms:purge-deleted`).
     */
    public function destroy(Request $request, Issuance $issuance): RedirectResponse
    {
        Gate::authorize('edit-records');

        $issuance->update(['deleted_by' => $request->user()->id]);
        $issuance->delete();
        AuditLog::record('rooms.issuance.deleted', $issuance, before: ['title' => $issuance->title]);

        return back()->with('status', 'Issuance deleted.');
    }

    /**
     * The PDF, shown in the browser.
     */
    public function file(Issuance $issuance): StreamedResponse|BinaryFileResponse
    {
        abort_unless(StoredFiles::exists($issuance->file_path), 404);

        $name = trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-zA-Z0-9_\-\s.]/', '', $issuance->title)));

        return StoredFiles::serve($issuance->file_path, ($name !== '' ? $name : 'document').'.pdf');
    }

    /**
     * Keeps the PDF at rooms/{category}/{year}/{title} - {date}.pdf, adding
     * " (1)", " (2)"... when that name is taken, as the legacy app did.
     */
    private function storePdf(UploadedFile $file, IssuanceCategory $category, string $title, string $issuedOn): string
    {
        $name = trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-zA-Z0-9_\-\s.]/', '', $title)));
        $name = $name !== '' ? $name : 'document';
        $directory = 'rooms/'.str_replace('/', '-', $category->folder()).'/'.substr($issuedOn, 0, 4);

        $candidate = "{$name} - {$issuedOn}.pdf";

        for ($counter = 1; Storage::exists("{$directory}/{$candidate}"); $counter++) {
            $candidate = "{$name} - {$issuedOn} ({$counter}).pdf";
        }

        return $file->storeAs($directory, $candidate);
    }
}
