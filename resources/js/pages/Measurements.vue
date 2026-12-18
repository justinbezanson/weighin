<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Archive,
    ArchiveRestore,
    Pencil,
    Plus,
    Ruler,
    Scale,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { index as measurements } from '@/routes/measurements';
import {
    archive as archiveType,
    destroy as destroyType,
    restore as restoreType,
    store as storeType,
    update as updateType,
} from '@/routes/measurements/types';

type MeasurementType = {
    id: number;
    name: string;
    dimension: 'weight' | 'length';
    is_builtin: boolean;
    is_archived: boolean;
    has_values: boolean;
    unit: string;
};

const props = defineProps<{
    types: MeasurementType[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Measurements',
                href: measurements(),
            },
        ],
    },
});

const activeTypes = computed(() =>
    props.types.filter((type) => !type.is_archived),
);
const archivedTypes = computed(() =>
    props.types.filter((type) => type.is_archived),
);

const createDialogOpen = ref(false);
const createForm = useForm({ name: '' });

const renameDialogOpen = ref(false);
const renamingType = ref<MeasurementType | null>(null);
const renameForm = useForm({ name: '' });

const archiveDialogOpen = ref(false);
const restoreDialogOpen = ref(false);
const deleteDialogOpen = ref(false);
const selectedType = ref<MeasurementType | null>(null);
const actionProcessing = ref(false);

function openCreateDialog(): void {
    createForm.clearErrors();
    createForm.reset();
    createDialogOpen.value = true;
}

function closeCreateDialog(): void {
    createDialogOpen.value = false;
    createForm.reset();
    createForm.clearErrors();
}

function createMeasurement(): void {
    createForm.post(storeType().url, {
        preserveScroll: true,
        onSuccess: () => {
            closeCreateDialog();
        },
    });
}

function openRenameDialog(type: MeasurementType): void {
    renamingType.value = type;
    renameForm.clearErrors();
    renameForm.name = type.name;
    renameDialogOpen.value = true;
}

function closeRenameDialog(): void {
    renameDialogOpen.value = false;
    renamingType.value = null;
    renameForm.reset();
    renameForm.clearErrors();
}

function renameMeasurement(): void {
    if (renamingType.value === null) {
        return;
    }

    renameForm.patch(updateType({ type: renamingType.value.id }).url, {
        preserveScroll: true,
        onSuccess: () => {
            closeRenameDialog();
        },
    });
}

function openActionDialog(
    type: MeasurementType,
    action: 'archive' | 'restore' | 'delete',
): void {
    selectedType.value = type;
    archiveDialogOpen.value = action === 'archive';
    restoreDialogOpen.value = action === 'restore';
    deleteDialogOpen.value = action === 'delete';
}

function closeActionDialogs(): void {
    archiveDialogOpen.value = false;
    restoreDialogOpen.value = false;
    deleteDialogOpen.value = false;
    selectedType.value = null;
}

function runAction(action: 'archive' | 'restore' | 'delete'): void {
    if (selectedType.value === null) {
        return;
    }

    actionProcessing.value = true;
    const options = {
        preserveScroll: true,
        onFinish: () => {
            actionProcessing.value = false;
        },
        onSuccess: () => {
            closeActionDialogs();
        },
    };

    if (action === 'archive') {
        router.post(
            archiveType({ type: selectedType.value.id }).url,
            {},
            options,
        );
        return;
    }

    if (action === 'restore') {
        router.post(
            restoreType({ type: selectedType.value.id }).url,
            {},
            options,
        );
        return;
    }

    router.delete(destroyType({ type: selectedType.value.id }).url, options);
}
</script>

<template>
    <Head title="Measurements" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold tracking-tight">
                    Measurements
                </h1>
                <p class="text-sm text-muted-foreground">
                    Manage the measurements you can record each day.
                </p>
            </div>
            <Button
                class="h-11 w-full sm:h-9 sm:w-auto"
                @click="openCreateDialog"
            >
                <Plus aria-hidden="true" />
                Add measurement
            </Button>
        </div>

        <section class="rounded-xl border border-border bg-card">
            <div class="border-b border-border px-4 py-4 sm:px-5">
                <h2 class="font-medium">Active measurements</h2>
                <p class="text-sm text-muted-foreground">
                    Active measurements appear on the dashboard for new entries.
                </p>
            </div>

            <ul
                v-if="activeTypes.length > 0"
                class="divide-y divide-border"
                aria-label="Active measurement types"
            >
                <li
                    v-for="type in activeTypes"
                    :key="type.id"
                    class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:p-5"
                >
                    <div class="flex min-w-0 flex-1 items-center gap-3">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                        >
                            <Scale
                                v-if="type.dimension === 'weight'"
                                class="size-5"
                                aria-hidden="true"
                            />
                            <Ruler v-else class="size-5" aria-hidden="true" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="truncate font-medium">
                                    {{ type.name }}
                                </p>
                                <Badge variant="secondary">
                                    {{
                                        type.is_builtin ? 'Built-in' : 'Custom'
                                    }}
                                </Badge>
                            </div>
                            <p class="text-sm text-muted-foreground">
                                Recorded in {{ type.unit }}
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="!type.is_builtin"
                        class="flex flex-wrap gap-2 sm:justify-end"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="h-10 sm:h-8"
                            @click="openRenameDialog(type)"
                        >
                            <Pencil class="size-4" aria-hidden="true" />
                            Rename
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="h-10 sm:h-8"
                            @click="openActionDialog(type, 'archive')"
                        >
                            <Archive class="size-4" aria-hidden="true" />
                            Archive
                        </Button>
                    </div>
                    <p
                        v-else
                        class="text-sm text-muted-foreground sm:text-right"
                    >
                        Always available
                    </p>
                </li>
            </ul>
            <p v-else class="p-5 text-sm text-muted-foreground">
                No active measurements. Restore an archived one or add a new
                one.
            </p>
        </section>

        <Collapsible
            v-if="archivedTypes.length > 0"
            class="rounded-xl border border-border bg-card"
        >
            <div
                class="flex items-center justify-between gap-4 px-4 py-4 sm:px-5"
            >
                <div>
                    <h2 class="font-medium">Archived measurements</h2>
                    <p class="text-sm text-muted-foreground">
                        Archived measurements stay in history but cannot be
                        added to new dates.
                    </p>
                </div>
                <CollapsibleTrigger as-child>
                    <Button variant="outline" size="sm" class="h-10 sm:h-8">
                        Show ({{ archivedTypes.length }})
                    </Button>
                </CollapsibleTrigger>
            </div>
            <CollapsibleContent class="border-t border-border">
                <ul
                    class="divide-y divide-border"
                    aria-label="Archived measurement types"
                >
                    <li
                        v-for="type in archivedTypes"
                        :key="type.id"
                        class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:p-5"
                    >
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <span
                                class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground"
                            >
                                <Ruler class="size-5" aria-hidden="true" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate font-medium">
                                        {{ type.name }}
                                    </p>
                                    <Badge variant="outline">Archived</Badge>
                                </div>
                                <p class="text-sm text-muted-foreground">
                                    {{
                                        type.has_values
                                            ? 'Has recorded values'
                                            : 'No recorded values'
                                    }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2 sm:justify-end">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-10 sm:h-8"
                                @click="openActionDialog(type, 'restore')"
                            >
                                <ArchiveRestore
                                    class="size-4"
                                    aria-hidden="true"
                                />
                                Restore
                            </Button>
                            <Button
                                v-if="!type.has_values"
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-10 border-destructive/40 text-destructive hover:bg-destructive/5 hover:text-destructive sm:h-8"
                                @click="openActionDialog(type, 'delete')"
                            >
                                <Trash2 class="size-4" aria-hidden="true" />
                                Delete
                            </Button>
                        </div>
                    </li>
                </ul>
            </CollapsibleContent>
        </Collapsible>

        <Dialog v-model:open="createDialogOpen">
            <DialogContent>
                <form
                    class="space-y-5"
                    novalidate
                    @submit.prevent="createMeasurement"
                >
                    <DialogHeader>
                        <DialogTitle>Add a measurement</DialogTitle>
                        <DialogDescription>
                            Create a custom body-length measurement. It will be
                            available on your dashboard right away.
                        </DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-2">
                        <Label for="measurement-name">Name</Label>
                        <Input
                            id="measurement-name"
                            v-model="createForm.name"
                            name="name"
                            type="text"
                            autocomplete="off"
                            enterkeyhint="done"
                            placeholder="Waist"
                            required
                            :aria-invalid="Boolean(createForm.errors.name)"
                            aria-describedby="measurement-name-help measurement-name-error"
                        />
                        <p
                            id="measurement-name-help"
                            class="text-xs text-muted-foreground"
                        >
                            Names are unique within your account, ignoring
                            capitalisation.
                        </p>
                        <div id="measurement-name-error" aria-live="polite">
                            <InputError :message="createForm.errors.name" />
                        </div>
                    </div>

                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            class="h-11 sm:h-9"
                            @click="closeCreateDialog"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            class="h-11 sm:h-9"
                            :disabled="createForm.processing"
                        >
                            <Spinner v-if="createForm.processing" />
                            Add measurement
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="renameDialogOpen">
            <DialogContent>
                <form
                    class="space-y-5"
                    novalidate
                    @submit.prevent="renameMeasurement"
                >
                    <DialogHeader>
                        <DialogTitle>Rename measurement</DialogTitle>
                        <DialogDescription>
                            This updates the label everywhere. Existing values
                            and dates stay the same.
                        </DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-2">
                        <Label for="rename-measurement-name">Name</Label>
                        <Input
                            id="rename-measurement-name"
                            v-model="renameForm.name"
                            name="name"
                            type="text"
                            autocomplete="off"
                            enterkeyhint="done"
                            required
                            :aria-invalid="Boolean(renameForm.errors.name)"
                            aria-describedby="rename-measurement-name-error"
                        />
                        <div
                            id="rename-measurement-name-error"
                            aria-live="polite"
                        >
                            <InputError :message="renameForm.errors.name" />
                        </div>
                    </div>

                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            class="h-11 sm:h-9"
                            @click="closeRenameDialog"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            class="h-11 sm:h-9"
                            :disabled="renameForm.processing"
                        >
                            <Spinner v-if="renameForm.processing" />
                            Save name
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="archiveDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Archive measurement?</DialogTitle>
                    <DialogDescription>
                        {{ selectedType?.name }} will be removed from new-entry
                        choices. Any recorded values will stay in your history.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button
                            type="button"
                            variant="outline"
                            class="h-11 sm:h-9"
                            >Cancel</Button
                        >
                    </DialogClose>
                    <Button
                        type="button"
                        class="h-11 sm:h-9"
                        :disabled="actionProcessing"
                        @click="runAction('archive')"
                    >
                        <Spinner v-if="actionProcessing" />
                        Archive measurement
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="restoreDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Restore measurement?</DialogTitle>
                    <DialogDescription>
                        {{ selectedType?.name }} will be available again for
                        daily entry and measurement management.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button
                            type="button"
                            variant="outline"
                            class="h-11 sm:h-9"
                            >Cancel</Button
                        >
                    </DialogClose>
                    <Button
                        type="button"
                        class="h-11 sm:h-9"
                        :disabled="actionProcessing"
                        @click="runAction('restore')"
                    >
                        <Spinner v-if="actionProcessing" />
                        Restore measurement
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="deleteDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Delete measurement?</DialogTitle>
                    <DialogDescription>
                        {{ selectedType?.name }} has no recorded values and can
                        be deleted permanently. This cannot be undone.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button
                            type="button"
                            variant="outline"
                            class="h-11 sm:h-9"
                            >Cancel</Button
                        >
                    </DialogClose>
                    <Button
                        type="button"
                        variant="destructive"
                        class="h-11 sm:h-9"
                        :disabled="actionProcessing"
                        @click="runAction('delete')"
                    >
                        <Spinner v-if="actionProcessing" />
                        Delete measurement
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
