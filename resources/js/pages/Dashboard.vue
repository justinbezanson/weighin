<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { CalendarDays, Ruler, Scale, Trash2, TriangleAlert } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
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
import { dashboard } from '@/routes';
import { store } from '@/routes/measurements';
import { destroy as destroyEntry } from '@/routes/measurements/entries';
import { destroy as destroyValue } from '@/routes/measurements/values';

type MeasurementType = {
    id: number;
    name: string;
    dimension: 'weight' | 'length';
    is_builtin: boolean;
    is_archived: boolean;
    unit: string;
    max: string;
    value: string | null;
};

type MeasurementEntry = {
    measurement_date: string;
    version: number;
};

const props = defineProps<{
    today: string;
    timezone: string;
    selectedDate: string;
    entry: MeasurementEntry;
    types: MeasurementType[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

function initialValues(): Record<number, string> {
    return Object.fromEntries(
        props.types.map((type) => [type.id, type.value ?? '']),
    );
}

const selectedDate = ref(props.selectedDate);

const form = useForm<{
    measurement_date: string;
    version: number;
    values: Record<number, string>;
}>({
    measurement_date: props.selectedDate,
    version: props.entry.version,
    values: initialValues(),
});

const valueDeleteForm = useForm<{
    measurement_date: string;
    version: number;
}>({
    measurement_date: props.selectedDate,
    version: props.entry.version,
});

const entryDeleteForm = useForm<{
    measurement_date: string;
    version: number;
}>({
    measurement_date: props.selectedDate,
    version: props.entry.version,
});

const pendingValueDelete = ref<MeasurementType | null>(null);
const dayDeleteOpen = ref(false);

watch(
    () => [props.selectedDate, props.entry.version, props.types] as const,
    () => {
        selectedDate.value = props.selectedDate;
        form.measurement_date = props.selectedDate;
        form.version = props.entry.version;
        form.values = initialValues();
        valueDeleteForm.measurement_date = props.selectedDate;
        valueDeleteForm.version = props.entry.version;
        entryDeleteForm.measurement_date = props.selectedDate;
        entryDeleteForm.version = props.entry.version;
    },
);

const formattedSelectedDate = computed(() =>
    new Intl.DateTimeFormat(undefined, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date(`${props.selectedDate}T12:00:00`)),
);

const isToday = computed(() => props.selectedDate === props.today);
const hasExistingValues = computed(() =>
    props.types.some((type) => type.value !== null),
);

const existingValuesLabel = computed(() =>
    props.types
        .filter((type) => type.value !== null)
        .map((type) => type.name)
        .join(', '),
);

function errorFor(typeId: number): string | undefined {
    return generalError(`values.${typeId}`);
}

function generalError(key: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[key];
}

function normalizedValue(value: string | number | null | undefined): string {
    if (value === null || value === undefined) {
        return '';
    }

    return String(value).trim();
}

function isChanged(type: MeasurementType): boolean {
    const value = normalizedValue(form.values[type.id]);

    if (value === '') {
        return false;
    }

    if (type.value === null) {
        return true;
    }

    return Number(value) !== Number(type.value);
}

const overwriteTypes = computed(() =>
    props.types.filter((type) => isChanged(type) && type.value !== null),
);

function visitDate(date: string): void {
    if (date === '' || date === props.selectedDate) {
        return;
    }

    router.get(
        dashboard().url,
        { date },
        {
            preserveScroll: true,
            preserveState: false,
            replace: true,
        },
    );
}

function submit(): void {
    const values: Record<number, string> = {};

    for (const type of props.types) {
        if (isChanged(type)) {
            values[type.id] = normalizedValue(form.values[type.id]);
        }
    }

    form.transform(() => ({
        measurement_date: props.selectedDate,
        version: props.entry.version,
        values,
    })).post(store().url, {
        preserveScroll: true,
    });
}

function confirmDeleteValue(type: MeasurementType): void {
    pendingValueDelete.value = type;
}

function deleteValue(): void {
    if (pendingValueDelete.value === null) {
        return;
    }

    valueDeleteForm
        .transform(() => ({
            measurement_date: props.selectedDate,
            version: props.entry.version,
        }))
        .delete(destroyValue({ type: pendingValueDelete.value.id }).url, {
            preserveScroll: true,
            onSuccess: () => {
                pendingValueDelete.value = null;
            },
        });
}

function deleteDay(): void {
    entryDeleteForm
        .transform(() => ({
            measurement_date: props.selectedDate,
            version: props.entry.version,
        }))
        .delete(destroyEntry().url, {
            preserveScroll: true,
            onSuccess: () => {
                dayDeleteOpen.value = false;
            },
        });
}
</script>

<template>
    <Head title="Dashboard" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 sm:p-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
        >
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ isToday ? "Today's measurement" : 'Measurement entry' }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ formattedSelectedDate }} · {{ timezone }}
                </p>
            </div>

            <div class="grid gap-2 sm:w-56">
                <Label for="measurement-date">Measurement date</Label>
                <div class="relative">
                    <CalendarDays
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        id="measurement-date"
                        v-model="selectedDate"
                        type="date"
                        :max="today"
                        class="h-11 pl-9 md:h-10"
                        @change="visitDate(selectedDate)"
                    />
                </div>
            </div>
        </div>

        <section
            v-if="types.length > 0"
            class="rounded-xl border border-border bg-card p-5 sm:p-6"
            aria-labelledby="measurements-heading"
        >
            <form class="space-y-5" novalidate @submit.prevent="submit">
                <div class="space-y-1">
                    <h2 id="measurements-heading" class="font-medium">
                        Record what you measured
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        Every measurement is optional, but save at least one
                        value for this date. Clearing a field keeps its stored
                        value unchanged.
                    </p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div
                        v-for="type in types"
                        :key="type.id"
                        class="grid content-start gap-2"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-2">
                                <span
                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                                >
                                    <Scale
                                        v-if="type.dimension === 'weight'"
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                    <Ruler
                                        v-else
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                </span>
                                <div>
                                    <Label :for="`measurement-${type.id}`">
                                        {{ type.name }} ({{ type.unit }})
                                    </Label>
                                    <p
                                        v-if="type.is_archived"
                                        class="text-xs text-muted-foreground"
                                    >
                                        Archived
                                    </p>
                                </div>
                            </div>

                            <Button
                                v-if="type.value !== null"
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="h-8 px-2 text-muted-foreground"
                                :aria-label="`Delete ${type.name} value for ${formattedSelectedDate}`"
                                @click="confirmDeleteValue(type)"
                            >
                                <Trash2 class="size-4" aria-hidden="true" />
                                Delete
                            </Button>
                        </div>

                        <Input
                            :id="`measurement-${type.id}`"
                            v-model="form.values[type.id]"
                            type="number"
                            inputmode="decimal"
                            enterkeyhint="done"
                            step="0.1"
                            min="0.1"
                            :max="type.max"
                            autocomplete="off"
                            class="h-12 text-base md:h-10 md:text-sm"
                            :aria-invalid="Boolean(errorFor(type.id))"
                            :aria-describedby="`measurement-help-${type.id} measurement-error-${type.id}`"
                        />
                        <p
                            :id="`measurement-help-${type.id}`"
                            class="text-xs text-muted-foreground"
                        >
                            Positive values with up to one decimal place.
                            Maximum {{ type.max }} {{ type.unit }}.
                        </p>
                        <div
                            :id="`measurement-error-${type.id}`"
                            aria-live="polite"
                        >
                            <InputError :message="errorFor(type.id)" />
                        </div>
                    </div>
                </div>

                <div
                    v-if="overwriteTypes.length > 0"
                    class="flex gap-3 rounded-lg border border-amber-300/70 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-100"
                    role="status"
                >
                    <TriangleAlert
                        class="mt-0.5 size-4 shrink-0"
                        aria-hidden="true"
                    />
                    <p>
                        Saving will replace existing values for
                        {{ overwriteTypes.map((type) => type.name).join(', ') }}
                        on {{ formattedSelectedDate }}.
                    </p>
                </div>

                <div
                    v-else-if="hasExistingValues"
                    class="flex gap-3 rounded-lg border border-amber-300/70 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-100"
                    role="status"
                >
                    <TriangleAlert
                        class="mt-0.5 size-4 shrink-0"
                        aria-hidden="true"
                    />
                    <p>
                        This date already has recorded values. Saving replaces
                        only the values you change. Clearing a field keeps its
                        stored value unchanged.
                    </p>
                </div>

                <div
                    v-if="generalError('values')"
                    class="rounded-lg border border-destructive/40 bg-destructive/5 p-3 text-sm text-destructive"
                    role="alert"
                >
                    {{ generalError('values') }}
                </div>

                <div
                    v-if="generalError('measurement')"
                    class="rounded-lg border border-destructive/40 bg-destructive/5 p-3 text-sm text-destructive"
                    role="alert"
                >
                    {{ generalError('measurement') }}
                </div>

                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div
                        class="flex flex-col gap-3 sm:flex-row sm:items-center"
                    >
                        <Button
                            type="submit"
                            size="lg"
                            class="h-12 w-full sm:h-10 sm:w-auto"
                            :disabled="form.processing"
                        >
                            <Spinner v-if="form.processing" />
                            {{
                                hasExistingValues
                                    ? 'Update measurements'
                                    : 'Save measurements'
                            }}
                        </Button>
                        <p
                            v-if="form.recentlySuccessful"
                            class="text-sm text-muted-foreground"
                            aria-live="polite"
                        >
                            Measurements saved.
                        </p>
                    </div>

                    <Button
                        v-if="hasExistingValues"
                        type="button"
                        variant="outline"
                        class="h-11 w-full border-destructive/40 text-destructive hover:bg-destructive/5 hover:text-destructive sm:h-10 sm:w-auto"
                        @click="dayDeleteOpen = true"
                    >
                        <Trash2 class="size-4" aria-hidden="true" />
                        Delete day
                    </Button>
                </div>
            </form>
        </section>

        <section
            v-else
            class="rounded-xl border border-border bg-card p-5 text-sm text-muted-foreground sm:p-6"
            role="status"
        >
            No measurements are available for this account yet. Complete setup
            or add a measurement type.
        </section>

        <Dialog
            :open="pendingValueDelete !== null"
            @update:open="
                (open) => {
                    if (!open) pendingValueDelete = null;
                }
            "
        >
            <DialogContent>
                <DialogHeader class="space-y-3">
                    <DialogTitle>Delete this measurement value?</DialogTitle>
                    <DialogDescription>
                        This will permanently remove the
                        <span class="font-medium text-foreground">{{
                            pendingValueDelete?.name
                        }}</span>
                        value recorded on
                        <span class="font-medium text-foreground">{{
                            formattedSelectedDate
                        }}</span
                        >. Other values for this date will remain.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="secondary">Cancel</Button>
                    </DialogClose>
                    <Button
                        variant="destructive"
                        :disabled="valueDeleteForm.processing"
                        @click="deleteValue"
                    >
                        <Spinner v-if="valueDeleteForm.processing" />
                        Delete value
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="dayDeleteOpen">
            <DialogContent>
                <DialogHeader class="space-y-3">
                    <DialogTitle>Delete this measurement day?</DialogTitle>
                    <DialogDescription>
                        This will permanently remove all measurements recorded
                        on
                        <span class="font-medium text-foreground">{{
                            formattedSelectedDate
                        }}</span
                        >:
                        <span class="font-medium text-foreground">{{
                            existingValuesLabel
                        }}</span
                        >.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="secondary">Cancel</Button>
                    </DialogClose>
                    <Button
                        variant="destructive"
                        :disabled="entryDeleteForm.processing"
                        @click="deleteDay"
                    >
                        <Spinner v-if="entryDeleteForm.processing" />
                        Delete day
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
