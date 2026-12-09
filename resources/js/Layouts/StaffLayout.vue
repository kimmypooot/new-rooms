<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { focusFirstErrorAfterInvalidSubmits } from '@cscro8/ui/Utils/focusFirstError.js';
import AppShell from '@cscro8/ui/Layouts/AppShell.vue';
import UserMenu from '../Components/Navigation/UserMenu.vue';
import AppFooter from '../Components/Navigation/AppFooter.vue';
import ModuleSearch from '../Components/Navigation/ModuleSearch.vue';
import AboutDialog from '../Components/Navigation/AboutDialog.vue';
import SessionTimeoutDialog from '../Components/Feedback/SessionTimeoutDialog.vue';
import { useBranding } from '../Composables/useBranding';

let removeErrorFocus = null;
onMounted(() => (removeErrorFocus = focusFirstErrorAfterInvalidSubmits()));
onBeforeUnmount(() => removeErrorFocus?.());

/**
 * The staff shell: the shared AppShell (@cscro8/ui) that IMIS runs on, filled
 * with ROOMS's brand, search, account menu and footer. The navy sidebar docks
 * on desktop (open until the person closes it, remembered per browser) and
 * overlays on smaller screens. "/" or Ctrl/Cmd+K focuses the search.
 * Server flash messages show as toasts (DialogHost, mounted in app.js).
 */
const page = usePage();
const brand = useBranding();
const aboutOpen = ref(false);

// The server builds the sidebar for the signed-in role (App\Support\Modules),
// so every entry it sends may be shown.
const navItems = computed(() => page.props.navigation);
</script>

<template>
    <AppShell
        :nav-items="navItems"
        variant="admin"
        storage-key="rooms.sidebar-open"
        default-open
        :nav="{ storageKey: 'rooms.nav-open' }"
        search-selector="[data-module-search]"
    >
        <template #brand>
            <img :src="brand.logo" alt="CSC" class="h-9 w-auto" />
            <span class="hidden flex-col sm:flex">
                <span class="text-lg leading-tight font-semibold text-link">CSC RO VIII</span>
                <span class="text-2xs leading-tight text-text-muted">Regional Office Orders and Memoranda Management System</span>
            </span>
        </template>

        <template #search>
            <ModuleSearch id="header-search" />
        </template>

        <template #search-mobile>
            <ModuleSearch id="header-search-mobile" />
        </template>

        <template #actions>
            <UserMenu v-if="page.props.auth.user" :user="page.props.auth.user" @about="aboutOpen = true" />
        </template>

        <template #overlays>
            <AboutDialog :open="aboutOpen" @close="aboutOpen = false" />
            <SessionTimeoutDialog v-if="page.props.auth.user" />
        </template>

        <template #sidebar-footer>
            <div class="px-3 text-xs leading-relaxed text-white/70">
                <p class="font-medium text-white/90">ROOMS v{{ page.props.app?.version }}</p>
                <p>CSC Regional Office VIII</p>
            </div>
        </template>

        <template #footer>
            <AppFooter class="print:hidden" @about="aboutOpen = true" />
        </template>

        <slot />
    </AppShell>
</template>
