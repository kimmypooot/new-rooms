<?php

namespace Tests\Feature;

use App\Enums\IssuanceCategory;
use App\Models\AuditLog;
use App\Models\Issuance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IssuanceTest extends TestCase
{
    use RefreshDatabase;

    private const ORDERS = '/issuances/regional-office-orders';

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'ROO No. 001, s. 2026 - Special Audit',
            'issued_on' => '2026-01-03',
            'file' => UploadedFile::fake()->create('order.pdf', 100, 'application/pdf'),
            ...$overrides,
        ];
    }

    public function test_a_category_page_lists_only_its_own_issuances(): void
    {
        Issuance::factory()->in(IssuanceCategory::Orders)->create(['title' => 'Visible order']);
        Issuance::factory()->in(IssuanceCategory::Memorandum)->create(['title' => 'A memorandum']);

        $this->actingAs(User::factory()->create())->get(self::ORDERS)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Issuances/Index')
                ->has('issuances.data', 1)
                ->where('issuances.data.0.title', 'Visible order'));
    }

    public function test_an_unknown_category_is_not_found(): void
    {
        $this->actingAs(User::factory()->create())->get('/issuances/nothing')->assertNotFound();
    }

    public function test_the_year_and_search_narrow_the_list(): void
    {
        Issuance::factory()->in(IssuanceCategory::Orders)->create(['title' => 'Travel authority', 'issued_on' => '2025-12-31']);
        Issuance::factory()->in(IssuanceCategory::Orders)->create(['title' => 'Travel authority', 'issued_on' => '2026-01-01']);
        Issuance::factory()->in(IssuanceCategory::Orders)->create(['title' => 'Committee meeting', 'issued_on' => '2026-02-01']);
        $this->actingAs(User::factory()->create());

        $this->get(self::ORDERS.'?year=2026')->assertInertia(fn ($page) => $page->has('issuances.data', 2)->where('years', ['2026', '2025']));
        $this->get(self::ORDERS.'?year=2026&search=travel')->assertInertia(fn ($page) => $page->has('issuances.data', 1));
    }

    public function test_an_admin_adds_an_issuance_with_the_pdf_on_the_private_disk(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(self::ORDERS, $this->payload())->assertSessionHasNoErrors();

        $issuance = Issuance::sole();
        $this->assertSame(IssuanceCategory::Orders, $issuance->category);
        $this->assertSame($admin->id, $issuance->created_by);
        Storage::disk('local')->assertExists($issuance->file_path);
        $this->assertStringStartsWith('rooms/Regional Office Orders/2026/', $issuance->file_path);
        $this->assertTrue(AuditLog::where('action', 'rooms.issuance.created')->exists());
    }

    public function test_a_user_cannot_add_edit_or_delete(): void
    {
        Storage::fake('local');
        $issuance = Issuance::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->post(self::ORDERS, $this->payload())->assertForbidden();
        $this->put("/issuances/{$issuance->id}", $this->payload())->assertForbidden();
        $this->delete("/issuances/{$issuance->id}")->assertForbidden();

        $this->assertSame(1, Issuance::count());
    }

    public function test_only_a_pdf_with_a_title_and_date_is_accepted(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->admin()->create());

        $this->post(self::ORDERS, $this->payload(['title' => '']))->assertSessionHasErrors('title');
        $this->post(self::ORDERS, $this->payload(['issued_on' => '03/01/2026']))->assertSessionHasErrors('issued_on');
        $this->post(self::ORDERS, $this->payload(['file' => null]))->assertSessionHasErrors('file');
        $this->post(self::ORDERS, $this->payload(['file' => UploadedFile::fake()->create('order.docx', 10)]))->assertSessionHasErrors('file');

        // A renamed web page: the name says PDF, the content does not.
        $path = tempnam(sys_get_temp_dir(), 'rooms');
        file_put_contents($path, '<html><body>not a pdf</body></html>');
        $this->post(self::ORDERS, $this->payload(['file' => new UploadedFile($path, 'order.pdf', 'application/pdf', null, true)]))->assertSessionHasErrors('file');
        @unlink($path);

        $this->assertSame(0, Issuance::count());
    }

    public function test_two_files_with_the_same_name_do_not_overwrite_each_other(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->admin()->create());

        $this->post(self::ORDERS, $this->payload());
        $this->post(self::ORDERS, $this->payload());

        $paths = Issuance::pluck('file_path');
        $this->assertCount(2, $paths->unique());
        $paths->each(fn ($path) => Storage::disk('local')->assertExists($path));
    }

    public function test_an_edit_keeps_the_pdf_unless_a_new_one_is_sent(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $this->post(self::ORDERS, $this->payload());
        $issuance = Issuance::sole();
        $original = $issuance->file_path;

        $this->put("/issuances/{$issuance->id}", $this->payload(['title' => 'Renamed', 'file' => null]))->assertSessionHasNoErrors();
        $this->assertSame($original, $issuance->fresh()->file_path);
        $this->assertSame('Renamed', $issuance->fresh()->title);
        $this->assertSame($admin->id, $issuance->fresh()->updated_by);

        $this->put("/issuances/{$issuance->id}", $this->payload(['title' => 'Renamed again']))->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($original);
        Storage::disk('local')->assertExists($issuance->fresh()->file_path);
    }

    public function test_deleting_hides_the_issuance_but_keeps_the_row_and_file(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $this->post(self::ORDERS, $this->payload());
        $issuance = Issuance::sole();

        $this->delete("/issuances/{$issuance->id}")->assertSessionHasNoErrors();

        $this->assertSoftDeleted($issuance);
        $this->assertSame($admin->id, Issuance::withTrashed()->sole()->deleted_by);
        Storage::disk('local')->assertExists($issuance->file_path);
        $this->get("/issuances/{$issuance->id}/file")->assertNotFound();
    }

    public function test_the_pdf_opens_in_the_browser_for_any_signed_in_user(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('rooms/test.pdf', '%PDF-1.4 test');
        $issuance = Issuance::factory()->create(['title' => 'ROO No. 1 / "special"', 'file_path' => 'rooms/test.pdf']);

        $this->get("/issuances/{$issuance->id}/file")->assertRedirect('/login');

        $response = $this->actingAs(User::factory()->create())->get("/issuances/{$issuance->id}/file")->assertOk();
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('ROO No. 1 special.pdf', $response->headers->get('Content-Disposition'));
    }

    public function test_a_missing_pdf_is_not_found(): void
    {
        Storage::fake('local');
        $issuance = Issuance::factory()->create();

        $this->actingAs(User::factory()->create())->get("/issuances/{$issuance->id}/file")->assertNotFound();
    }

    public function test_search_needs_two_characters_and_looks_in_every_category(): void
    {
        Issuance::factory()->in(IssuanceCategory::Orders)->create(['title' => 'Leave of absence']);
        Issuance::factory()->in(IssuanceCategory::Attendance)->create(['title' => 'Leave credits']);
        Issuance::factory()->in(IssuanceCategory::Training)->create(['title' => 'Workshop']);
        $this->actingAs(User::factory()->create());

        $this->get('/search?search=l')->assertInertia(fn ($page) => $page->where('searched', false)->where('results', null));
        $this->get('/search?search=leave')->assertInertia(fn ($page) => $page->where('searched', true)->has('results.data', 2));
    }

    public function test_search_takes_wildcards_literally(): void
    {
        Issuance::factory()->create(['title' => '100% compliance']);
        Issuance::factory()->create(['title' => 'Anything else']);
        $this->actingAs(User::factory()->create());

        $this->get('/search?search=0%25')->assertInertia(fn ($page) => $page->has('results.data', 1));
        $this->get('/search?search=__')->assertInertia(fn ($page) => $page->has('results.data', 0));
    }

    public function test_purge_removes_only_issuances_deleted_over_30_days_ago(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('rooms/old.pdf', 'x');
        Storage::disk('local')->put('rooms/recent.pdf', 'x');
        $old = Issuance::factory()->create(['file_path' => 'rooms/old.pdf']);
        $recent = Issuance::factory()->create(['file_path' => 'rooms/recent.pdf']);
        $active = Issuance::factory()->create();
        $old->delete();
        $recent->delete();
        Issuance::withTrashed()->whereKey($old->id)->update(['deleted_at' => now()->subDays(31)]);

        $this->artisan('rooms:purge-deleted')->assertSuccessful();

        $this->assertDatabaseMissing('issuances', ['id' => $old->id]);
        Storage::disk('local')->assertMissing('rooms/old.pdf');
        $this->assertSoftDeleted($recent);
        Storage::disk('local')->assertExists('rooms/recent.pdf');
        $this->assertNotSoftDeleted($active);
    }
}
