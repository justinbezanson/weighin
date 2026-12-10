<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Scale, TriangleAlert } from '@lucide/vue';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { dashboard } from '@/routes';
import { store } from '@/routes/measurements';

type MeasurementEntry = {
    measurement_date: string;
    version: number;
    weight: string | null;
};

const props = defineProps<{
    today: string;
    timezone: string;
    entry: MeasurementEntry;
    weight: {
        available: boolean;
        unit: string;
        max: string;
    };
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

const initialWeight = computed(() => props.entry.weight ?? '');

const form = useForm({
    measurement_date: props.today,
    version: props.entry.version,
    weight: initialWeight.value,
    measurement: '',
});

watch(
    () => [props.today, props.entry.version, props.entry.weight] as const,
    ([today, version, weight]) => {
        form.measurement_date = today;
        form.version = version;
        form.weight = weight ?? '';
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

const hasExistingWeight = computed(() => props.entry.weight !== null);

const isWeightChanged = computed(() => {
    if (form.weight.trim() === '') {
        return false;
    }

    if (initialWeight.value === '') {
        return true;
    }

    return Number(form.weight) !== Number(initialWeight.value);
});

function submit(): void {
    const payload: Record<string, string | number> = {
        measurement_date: props.today,
        version: props.entry.version,
    };

    if (isWeightChanged.value) {
        payload.weight = form.weight;
    }

    form.transform(() => payload).post(store().url, {
        preserveScroll: true,
        onSuccess: () => {
            form.weight = props.entry.weight ?? '';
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
            v-if="weight.available"
            class="rounded-xl border border-border bg-card p-5 sm:p-6"
            aria-labelledby="weight-heading"
        >
            <form class="space-y-5" novalidate @submit.prevent="submit">
                <div class="flex items-start gap-3">
                    <span
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    >
                        <Scale class="size-5" aria-hidden="true" />
                    </span>
                    <div class="space-y-1">
                        <h2 id="weight-heading" class="font-medium">Weight</h2>
                        <p class="text-sm text-muted-foreground">
                            Enter one decimal place. Maximum {{ weight.max }}
                            {{ weight.unit }}.
                        </p>
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="weight">Weight ({{ weight.unit }})</Label>
                    <Input
                        id="weight"
                        v-model="form.weight"
                        type="number"
                        inputmode="decimal"
                        enterkeyhint="done"
                        step="0.1"
                        min="0.1"
                        :max="weight.max"
                        autocomplete="off"
                        class="h-12 text-base md:h-10 md:text-sm"
                        :aria-invalid="Boolean(form.errors.weight)"
                        aria-describedby="weight-help weight-error"
                    />
                    <p id="weight-help" class="text-xs text-muted-foreground">
                        Positive values with up to one decimal place.
                    </p>
                    <div id="weight-error" aria-live="polite">
                        <InputError :message="form.errors.weight" />
                    </div>
                </div>

                <div
                    v-if="hasExistingWeight"
                    class="flex gap-3 rounded-lg border border-amber-300/70 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-100"
                    role="status"
                >
                    <TriangleAlert
                        class="mt-0.5 size-4 shrink-0"
                        aria-hidden="true"
                    />
                    <p>
                        Saving replaces your stored Weight for
                        {{ formattedToday }}. Clearing the field keeps the
                        stored value unchanged.
                    </p>
                </div>

                <div
                    v-if="form.errors.measurement"
                    class="rounded-lg border border-destructive/40 bg-destructive/5 p-3 text-sm text-destructive"
                    role="alert"
                >
                    {{ form.errors.measurement }}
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
                            hasExistingWeight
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
            Weight is not available for this account yet. Complete setup or
            check your measurement settings.
        </section>
    </div>
</template>
