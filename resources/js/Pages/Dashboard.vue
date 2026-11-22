<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import StaffLayout from '@/Layouts/StaffLayout.vue';
import DashboardBanner from '@/Components/Admin/DashboardBanner.vue';
import Icon from '@cscro8/ui/Components/UI/Icon.vue';
import EmptyState from '@cscro8/ui/Components/UI/EmptyState.vue';

defineProps({
    generatedAt: { type: String, required: true },
    categories: { type: Array, required: true },
    total: { type: Number, required: true },
    recent: { type: Array, required: true },
});

const page = usePage();
const roleLabel = computed(() => page.props.auth.user.role_label);

const refreshing = ref(false);
const refresh = () => {
    refreshing.value = true;
    router.reload({ only: ['generatedAt', 'categories', 'total', 'recent'], onFinish: () => (refreshing.value = false) });
};
</script>

<template>
    <Head title="Dashboard" />

    <StaffLayout>
        <DashboardBanner :badge="roleLabel" badge-icon="documentText" :generated-at="generatedAt" :refreshing="refreshing" @refresh="refresh" />

        <div class="space-y-6">
            <section aria-label="Issuances by category">
                <h2 class="mb-3 text-xs font-semibold tracking-wide text-text-muted uppercase">{{ total }} issuances on record</h2>
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <Link
                        v-for="category in categories"
                        :key="category.href"
                        :href="category.href"
                        class="group flex items-start gap-3 rounded-lg border border-border bg-surface p-4 transition-colors hover:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring"
                    >
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-info-bg text-primary" aria-hidden="true"><Icon :name="category.icon" /></span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-text group-hover:text-primary">{{ category.label }}</span>
                            <span class="mt-1 block text-xs text-text-muted">{{ category.count }} {{ category.count === 1 ? 'issuance' : 'issuances' }}</span>
                        </span>
                    </Link>
                </div>
            </section>

            <section aria-label="Recently added" class="rounded-lg border border-border bg-surface">
                <h2 class="border-b border-border px-4 py-3 text-sm font-semibold text-text">Recently added</h2>
                <EmptyState v-if="recent.length === 0" icon="documentText" title="Nothing yet" description="Issuances appear here as they are added." />
                <ul v-else class="divide-y divide-border">
                    <li v-for="issuance in recent" :key="issuance.id" class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                        <div class="min-w-0">
                            <a :href="`/issuances/${issuance.id}/file`" target="_blank" rel="noopener noreferrer" class="text-sm font-medium text-primary hover:underline">{{ issuance.title }}</a>
                            <p class="mt-0.5 text-xs text-text-muted">
                                <Link :href="issuance.category_path" class="hover:underline">{{ issuance.category }}</Link>
                                · {{ issuance.issued_on_display }}
                            </p>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </StaffLayout>
</template>
