<?php

namespace App\Support;

use App\Enums\IssuanceCategory;
use App\Enums\UserRole;

/**
 * The ROOMS pages, as the legacy sidebar (`../rooms/inc/sidebar.php`) laid them
 * out: the dashboard, the search, and a page per issuance category. Both roles
 * see every page; only administrators add, edit and delete (the `edit-records`
 * gate). One registry feeds the sidebar and the route guards.
 */
class Modules
{
    /**
     * Every page: path, label, icon.
     *
     * @return array<string, array{path: string, label: string, icon: string}>
     */
    public static function pages(): array
    {
        $pages = [
            'dashboard' => ['path' => '/dashboard', 'label' => 'Dashboard', 'icon' => 'home'],
            'search' => ['path' => '/search', 'label' => 'Search Issuances', 'icon' => 'search'],
        ];

        foreach (IssuanceCategory::cases() as $category) {
            $pages[$category->moduleKey()] = ['path' => $category->path(), 'label' => $category->label(), 'icon' => $category->icon()];
        }

        return $pages;
    }

    /**
     * The sidebar for a role, in the shape SidebarNav takes: the dashboard and
     * search, then the issuance categories grouped under "Issuances".
     *
     * @return list<array<string, mixed>>
     */
    public static function navigation(UserRole $role): array
    {
        $leaf = fn (array $page): array => ['label' => $page['label'], 'href' => $page['path'], 'icon' => $page['icon']];
        $pages = self::pages();

        return [
            $leaf($pages['dashboard']),
            $leaf($pages['search']),
            [
                'group' => 'Issuances',
                'icon' => 'documentText',
                'static' => true,
                'items' => array_values(array_map($leaf, array_diff_key($pages, ['dashboard' => 1, 'search' => 1]))),
            ],
        ];
    }

    /**
     * Whether a role may open the page.
     */
    public static function allows(UserRole $role, string $key): bool
    {
        return array_key_exists($key, self::pages());
    }
}
