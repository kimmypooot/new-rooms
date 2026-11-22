<script setup>
import { Head, Link } from '@inertiajs/vue3';
import StaffLayout from '@/Layouts/StaffLayout.vue';
import PageHeader from '@cscro8/ui/Components/UI/PageHeader.vue';
import Button from '@cscro8/ui/Components/UI/Button.vue';
import Table from '@cscro8/ui/Components/UI/Table.vue';
import Pagination from '@cscro8/ui/Components/UI/Pagination.vue';
import EmptyState from '@cscro8/ui/Components/UI/EmptyState.vue';
import Icon from '@cscro8/ui/Components/UI/Icon.vue';
import SearchBox from '@/Components/Forms/SearchBox.vue';
import { useListFilters } from '@/Composables/useListFilters';

const props = defineProps({
    q: { type: String, required: true },
    searched: { type: Boolean, required: true },
    results: { type: Object, default: null },
    minimum: { type: Number, required: true },
});

// The list filter composable names its text filter `search`; the address says `q`.
const filters = useListFilters('/search', { search: props.q });
</script>

<template>
    <Head title="Search Issuances" />

    <StaffLayout>
        <PageHeader title="Search Issuances" description="Find an issuance by its title in any category." :breadcrumbs="[{ label: 'Dashboard', href: '/dashboard' }, { label: 'Search' }]" />

        <div class="mb-4 rounded-lg border border-border bg-surface p-4">
            <SearchBox v-model="filters.search" label="Search issuances" :placeholder="`Type at least ${minimum} characters`" />
        </div>

        <EmptyState v-if="!searched" icon="search" title="Search the issuances" :description="`Type at least ${minimum} characters of a title.`" />

        <template v-else>
            <Table :empty="results.data.length === 0">
                <template #empty>
                    <EmptyState icon="search" title="No matches" description="Try other words from the title." />
                </template>
                <thead>
                    <tr>
                        <th scope="col">Title</th>
                        <th scope="col">Category</th>
                        <th scope="col">Date issued</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="issuance in results.data" :key="issuance.id">
                        <td class="font-medium">{{ issuance.title }}</td>
                        <td><Link :href="issuance.category_path" class="text-primary hover:underline">{{ issuance.category }}</Link></td>
                        <td class="whitespace-nowrap">{{ issuance.issued_on_display }}</td>
                        <td class="text-right">
                            <Button variant="ghost" size="sm" :href="`/issuances/${issuance.id}/file`" external>
                                <Icon name="eye" size="sm" />
                                View
                            </Button>
                        </td>
                    </tr>
                </tbody>
            </Table>

            <p class="mt-3 text-sm text-text-muted">{{ results.total }} matches</p>
            <Pagination :prev-url="results.prev_page_url" :next-url="results.next_page_url" :current-page="results.current_page" :last-page="results.last_page" />
        </template>
    </StaffLayout>
</template>
