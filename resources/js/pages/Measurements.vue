<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Plus, Ruler, Scale } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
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
import { store as storeType } from '@/routes/measurements/types';

type MeasurementType = {
    id: number;
    name: string;
    dimension: 'weight' | 'length';
    is_builtin: boolean;
    unit: string;
};

defineProps<{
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

const dialogOpen = ref(false);
const createForm = useForm({ name: '' });

function openDialog(): void {
    createForm.clearErrors();
    createForm.reset();
    dialogOpen.value = true;
}

function closeDialog(): void {
    dialogOpen.value = false;
    createForm.reset();
    createForm.clearErrors();
}

function createMeasurement(): void {
    createForm.post(storeType().url, {
        preserveScroll: true,
        onSuccess: () => {
            closeDialog();
        },
    });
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
                    These are the measurements you can record each day.
                </p>
            </div>
            <Button class="h-11 w-full sm:h-9 sm:w-auto" @click="openDialog">
                <Plus aria-hidden="true" />
                Add measurement
            </Button>
        </div>

        <section class="rounded-xl border border-border bg-card">
            <ul
                v-if="types.length > 0"
                class="divide-y divide-border"
                aria-label="Active measurement types"
            >
                <li
                    v-for="type in types"
                    :key="type.id"
                    class="flex items-center gap-3 p-4 sm:p-5"
                >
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
                        <p class="truncate font-medium">{{ type.name }}</p>
                        <p class="text-sm text-muted-foreground">
                            Recorded in {{ type.unit }}
                        </p>
                    </div>
                    <Badge variant="secondary">
                        {{ type.is_builtin ? 'Built-in' : 'Custom' }}
                    </Badge>
                </li>
            </ul>
            <p v-else class="p-5 text-sm text-muted-foreground">
                No measurements yet. Add one to start recording.
            </p>
        </section>

        <Dialog v-model:open="dialogOpen">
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
                            @click="closeDialog"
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
    </div>
</template>
