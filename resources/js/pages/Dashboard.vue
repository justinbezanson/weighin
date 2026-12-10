<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Ruler, Scale, TriangleAlert } from '@lucide/vue';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { dashboard } from '@/routes';
import { store } from '@/routes/measurements';

type MeasurementType = {
    id: number;
    name: string;
    dimension: 'weight' | 'length';
    is_builtin: boolean;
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

const form = useForm<{
    measurement_date: string;
    version: number;
    values: Record<number, string>;
}>({
    measurement_date: props.today,
    version: props.entry.version,
    values: initialValues(),
});

watch(
    () => [props.today, props.entry.version] as const,
    ([today, version]) => {
        form.measurement_date = today;
        form.version = version;
        form.values = initialValues();
    },
);

const formattedToday = computed(() =>
    new Intl.DateTimeFormat(undefined, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date(`${props.today}T12:00:00`)),
);

const hasExistingValues = computed(() =>
    props.types.some((type) => type.value !== null),
);

function errorFor(typeId: number): string | undefined {
    return generalError(`values.${typeId}`);
}

function generalError(key: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[key];
}

function isChanged(type: MeasurementType): boolean {
    const value = form.values[type.id]?.trim() ?? '';

    if (value === '') {
        return false;
    }

    if (type.value === null) {
        return true;
    }

    return Number(value) !== Number(type.value);
}

function submit(): void {
    const values: Record<number, string> = {};

    for (const type of props.types) {
        if (isChanged(type)) {
            values[type.id] = form.values[type.id];
        }
    }

    form.transform(() => ({
        measurement_date: props.today,
        version: props.entry.version,
        values,
    })).post(store().url, {
        preserveScroll: true,
        onSuccess: () => {
            form.values = initialValues();
        },
    });
}
</script>

<template>
    <Head title="Dashboard" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 sm:p-6">
        <div class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">
                Today's measurement
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ formattedToday }} · {{ timezone }}
            </p>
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
                        value each day.
                    </p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div
                        v-for="type in types"
                        :key="type.id"
                        class="grid content-start gap-2"
                    >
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
                            <Label :for="`measurement-${type.id}`">
                                {{ type.name }} ({{ type.unit }})
                            </Label>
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
                    v-if="hasExistingValues"
                    class="flex gap-3 rounded-lg border border-amber-300/70 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-100"
                    role="status"
                >
                    <TriangleAlert
                        class="mt-0.5 size-4 shrink-0"
                        aria-hidden="true"
                    />
                    <p>
                        Saving replaces the values you change for
                        {{ formattedToday }}. Clearing a field keeps its stored
                        value unchanged.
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

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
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
    </div>
</template>
