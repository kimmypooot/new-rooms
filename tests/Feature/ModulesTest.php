<?php

namespace Tests\Feature;

use App\Enums\IssuanceCategory;
use App\Enums\UserRole;
use App\Models\Issuance;
use App\Models\User;
use App\Support\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_dashboard_counts_each_category_and_lists_the_latest(): void
    {
        Issuance::factory()->count(2)->in(IssuanceCategory::Orders)->create();
        Issuance::factory()->in(IssuanceCategory::Awa)->create();

        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->has('navigation', 9)
                ->has('categories', 7)
                ->where('total', 3)
                ->where('categories.4.count', 2)
                ->has('recent', 3));
    }

    public function test_every_role_can_open_every_page(): void
    {
        foreach ([UserRole::User, UserRole::Admin] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));

            foreach (Modules::pages() as $page) {
                $this->get($page['path'])->assertOk();
            }
        }
    }

    public function test_only_an_admin_gets_the_edit_permission(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn ($page) => $page->where('auth.permissions', []));
        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertInertia(fn ($page) => $page->where('auth.permissions', ['edit-records']));
    }

    public function test_pages_need_a_signed_in_user(): void
    {
        $this->get('/search')->assertRedirect('/login');
        $this->get('/issuances/regional-office-orders')->assertRedirect('/login');
    }
}
