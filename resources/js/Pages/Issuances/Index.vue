<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import StaffLayout from '@/Layouts/StaffLayout.vue';
import PageHeader from '@cscro8/ui/Components/UI/PageHeader.vue';
import Button from '@cscro8/ui/Components/UI/Button.vue';
import Table from '@cscro8/ui/Components/UI/Table.vue';
import Pagination from '@cscro8/ui/Components/UI/Pagination.vue';
import EmptyState from '@cscro8/ui/Components/UI/EmptyState.vue';
import Icon from '@cscro8/ui/Components/UI/Icon.vue';
import Modal from '@cscro8/ui/Components/Feedback/Modal.vue';
import SearchBox from '@/Components/Forms/SearchBox.vue';
import Select from '@cscro8/ui/Components/Forms/Select.vue';
import Textarea from '@cscro8/ui/Components/Forms/Textarea.vue';
import TextInput from '@cscro8/ui/Components/Forms/TextInput.vue';
import FormGroup from '@cscro8/ui/Components/Forms/FormGroup.vue';
import ErrorSummary from '@cscro8/ui/Components/Feedback/ErrorSummary.vue';
import { useUnsavedChanges } from '@cscro8/ui/Composables/useUnsavedChanges.js';
import FileInput from '@cscro8/ui/Components/Forms/FileInput.vue';
import { confirm } from '@cscro8/ui/Composables/useDialog.js';
import { useAuthorization } from '@/Composables/useAuthorization';
import { useListFilters } from '@/Composables/useListFilters';

const props = defineProps({
    category: { type: Object, required: true },
    issuances: { type: Object, required: true },
    filters: { type: Object, required: true },
    years: { type: Array, required: true },
});

const { can } = useAuthorization();
const canEdit = can('edit-records');

const filters = useListFilters(props.category.path, { search: props.filters.search, year: props.filters.year });

const editing = ref(null);
const formOpen = ref(false);
const form = useForm({ title: '', issued_on: '', file: null });

useUnsavedChanges(form);

const openForm = (issuance = null) => {
    editing.value = issuance;
    form.defaults({ title: issuance?.title ?? '', issued_on: issuance?.issued_on ?? '', file: null });
    form.reset();
    form.clearErrors();
    formOpen.value = true;
};

const saveForm = () => {
    const options = { forceFormData: true, preserveScroll: true, onSuccess: () => (formOpen.value = false) };

    // A file can only be sent with POST, so an edit is a POST that says it is a PUT.
    editing.value
        ? form.transform((data) => ({ ...data, _method: 'put' })).post(`/issuances/${editing.value.id}`, options)
        : form.post(props.category.path, options);
};

const remove = async (issuance) => {
    const confirmed = await confirm({
        title: 'Delete this issuance?',
        text: issuance.title,
        confirmText: 'Delete',
        tone: 'danger',
    });

    if (confirmed) {
        router.delete(`/issuances/${issuance.id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="category.label" />

    <StaffLayout>
        <PageHeader :title="category.label" :description="category.description" :breadcrumbs="[{ label: 'Dashboard', href: '/dashboard' }, { label: category.label }]">
            <template v-if="canEdit" #actions>
                <Button @click="openForm()">
                    <Icon name="plus" size="sm" />
                    Add new issuance
                </Button>
            </template>
        </PageHeader>

        <div class="mb-4 flex flex-wrap items-end gap-3 rounded-lg border border-border bg-surface p-4">
            <SearchBox v-model="filters.search" label="Search this category" placeholder="Search by title" />
            <div>
                <label for="filter-year" class="sr-only">Year</label>
                <Select id="filter-year" v-model="filters.year" :options="[{ value: '', label: 'All years' }, ...years.map((year) => ({ value: year, label: year }))]" />
            </div>
        </div>

        <Table :empty="issuances.data.length === 0">
            <template #empty>
                <EmptyState icon="documentText" title="No issuances" description="Try another search or year." />
            </template>
            <thead>
                <tr>
                    <th scope="col">Title</th>
                    <th scope="col">Date issued</th>
                    <th scope="col"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="issuance in issuances.data" :key="issuance.id">
                    <td class="font-medium">{{ issuance.title }}</td>
                    <td class="whitespace-nowrap">{{ issuance.issued_on_display }}</td>
                    <td class="whitespace-nowrap text-right">
                        <div class="flex items-center justify-end gap-1">
                            <Button variant="ghost" size="sm" :href="`/issuances/${issuance.id}/file`" external>
                                <Icon name="eye" size="sm" />
                                View
                            </Button>
                            <template v-if="canEdit">
                                <Button variant="ghost" size="sm" @click="openForm(issuance)">
                                    <Icon name="pencil" size="sm" />
                                    Edit
                                </Button>
                                <Button variant="ghost" size="sm" @click="remove(issuance)">
                                    <Icon name="trash" size="sm" />
                                    Delete
                                </Button>
                            </template>
                        </div>
                    </td>
                </tr>
            </tbody>
        </Table>

        <p class="mt-3 text-sm text-text-muted">{{ issuances.total }} issuances</p>
        <Pagination :prev-url="issuances.prev_page_url" :next-url="issuances.next_page_url" :current-page="issuances.current_page" :last-page="issuances.last_page" />

        <Modal v-if="canEdit" :open="formOpen" :title="editing ? 'Edit issuance' : 'Add new issuance'" :tone="editing ? 'primary' : 'success'" icon="documentText" size="lg" @close="formOpen = false">
            <form id="issuance-form" class="space-y-4" @submit.prevent="saveForm">
                <ErrorSummary :errors="form.errors" />
                <FormGroup id="issuance-title" label="Title" :error="form.errors.title">
                    <Textarea id="issuance-title" v-model="form.title" :rows="3" :invalid="!!form.errors.title" />
                </FormGroup>
                <FormGroup id="issuance-issued-on" label="Date issued" required :error="form.errors.issued_on">
                    <TextInput id="issuance-issued-on" v-model="form.issued_on" type="date" :invalid="!!form.errors.issued_on" />
                </FormGroup>
                <FormGroup
                    id="issuance-file"
                    label="PDF file"
                    :helper-text="editing ? 'A file is on record. Choose another only to replace it. PDF, up to 10 MB.' : 'PDF, up to 10 MB.'"
                    :error="form.errors.file"
                >
                    <FileInput id="issuance-file" accept=".pdf,application/pdf" :invalid="!!form.errors.file" @update:model-value="form.file = $event" />
                </FormGroup>
            </form>
            <template #footer>
                <Button variant="secondary" @click="formOpen = false">Cancel</Button>
                <Button type="submit" form="issuance-form" :loading="form.processing">{{ editing ? 'Save changes' : 'Add issuance' }}</Button>
            </template>
        </Modal>
    </StaffLayout>
</template>
