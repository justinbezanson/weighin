<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Scale } from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    resolveTimezone,
    resolveUnitPreference,
    type UnitPreference,
} from '@/lib/preferences';
import { store } from '@/routes/setup';

type TemplateOption = {
    value: string;
    label: string;
};

const props = defineProps<{
    defaults: {
        unit_preference: string | null;
        timezone: string | null;
    };
    templates: TemplateOption[];
    timezones: string[];
}>();

defineOptions({
    layout: {
        title: 'Set up WeighIn',
        description:
            'Choose how you measure and which body measurements you want to track. You can change your preferences later in Settings.',
    },
});

const form = useForm({
    unit_preference: resolveUnitPreference(props.defaults.unit_preference),
    timezone: resolveTimezone(props.defaults.timezone),
    templates: [] as string[],
});

const unitOptions: {
    value: UnitPreference;
    label: string;
    description: string;
}[] = [
    {
        value: 'metric',
        label: 'Metric',
        description: 'Kilograms and centimetres',
    },
    {
        value: 'imperial',
        label: 'Imperial',
        description: 'Pounds and inches',
    },
];

const selectedTemplateCount = computed(() => form.templates.length);

function submit(): void {
    form.post(store().url, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Set up WeighIn" />

    <form class="space-y-8" @submit.prevent="submit">
        <section
            class="space-y-4 rounded-xl border border-border bg-card p-5 sm:p-6"
            aria-labelledby="units-heading"
        >
            <div class="space-y-1">
                <h2 id="units-heading" class="font-medium">Unit preference</h2>
                <p id="units-help" class="text-sm text-muted-foreground">
                    We suggested a unit based on your browser locale. Choose the
                    one you want to use everywhere in WeighIn.
                </p>
            </div>

            <fieldset
                :aria-invalid="Boolean(form.errors.unit_preference)"
                aria-describedby="units-help unit-error"
            >
                <legend class="sr-only">Unit preference</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label
                        v-for="option in unitOptions"
                        :key="option.value"
                        class="flex cursor-pointer items-start gap-3 rounded-lg border border-input p-4 transition-colors focus-within:border-ring focus-within:ring-2 focus-within:ring-ring/50 hover:bg-muted/50"
                    >
                        <input
                            v-model="form.unit_preference"
                            type="radio"
                            name="unit_preference"
                            :value="option.value"
                            class="mt-0.5 size-4 shrink-0 accent-primary focus-visible:outline-none"
                        />
                        <span class="space-y-0.5">
                            <span class="block text-sm font-medium">{{
                                option.label
                            }}</span>
                            <span class="block text-sm text-muted-foreground">{{
                                option.description
                            }}</span>
                        </span>
                    </label>
                </div>
            </fieldset>

            <div id="unit-error" aria-live="polite">
                <InputError :message="form.errors.unit_preference" />
            </div>
        </section>

        <section
            class="space-y-4 rounded-xl border border-border bg-card p-5 sm:p-6"
            aria-labelledby="timezone-heading"
        >
            <div class="space-y-1">
                <h2 id="timezone-heading" class="font-medium">Timezone</h2>
                <p id="timezone-help" class="text-sm text-muted-foreground">
                    We use your timezone to decide which local day a measurement
                    belongs to. We detected one from your browser; edit it if it
                    is not right.
                </p>
            </div>

            <div class="grid gap-2">
                <Label for="timezone">IANA timezone</Label>
                <Input
                    id="timezone"
                    v-model="form.timezone"
                    name="timezone"
                    list="timezone-options"
                    autocomplete="off"
                    spellcheck="false"
                    placeholder="e.g. Europe/London"
                    :aria-invalid="Boolean(form.errors.timezone)"
                    aria-describedby="timezone-help timezone-error"
                />
                <datalist id="timezone-options">
                    <option
                        v-for="timezone in timezones"
                        :key="timezone"
                        :value="timezone"
                    />
                </datalist>
                <div id="timezone-error" aria-live="polite">
                    <InputError :message="form.errors.timezone" />
                </div>
            </div>
        </section>

        <section
            class="space-y-4 rounded-xl border border-border bg-card p-5 sm:p-6"
            aria-labelledby="templates-heading"
        >
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 id="templates-heading" class="font-medium">
                        Body measurements
                    </h2>
                    <span
                        class="rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium text-muted-foreground"
                    >
                        Optional
                    </span>
                </div>
                <p id="templates-help" class="text-sm text-muted-foreground">
                    Select the measurements you want to track. You can add more
                    later. Weight is always included as a built-in measurement.
                </p>
            </div>

            <fieldset aria-describedby="templates-help templates-error">
                <legend class="sr-only">Body measurements</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label
                        v-for="template in templates"
                        :key="template.value"
                        class="flex cursor-pointer items-center gap-3 rounded-lg border border-input p-3 transition-colors focus-within:border-ring focus-within:ring-2 focus-within:ring-ring/50 hover:bg-muted/50"
                    >
                        <input
                            v-model="form.templates"
                            type="checkbox"
                            name="templates[]"
                            :value="template.value"
                            class="size-4 shrink-0 rounded border-input accent-primary focus-visible:outline-none"
                        />
                        <span class="text-sm font-medium">{{
                            template.label
                        }}</span>
                    </label>
                </div>
            </fieldset>

            <p class="text-sm text-muted-foreground" aria-live="polite">
                {{ selectedTemplateCount }}
                {{
                    selectedTemplateCount === 1 ? 'measurement' : 'measurements'
                }}
                selected
            </p>

            <div id="templates-error" aria-live="polite">
                <InputError :message="form.errors.templates" />
            </div>
        </section>

        <section
            class="flex flex-col gap-4 rounded-xl border border-border bg-muted/30 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6"
        >
            <div class="flex items-start gap-3">
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                >
                    <Scale class="size-5" aria-hidden="true" />
                </span>
                <div>
                    <p class="text-sm font-medium">Weight is included</p>
                    <p class="text-sm text-muted-foreground">
                        Your built-in Weight measurement will be ready on the
                        dashboard.
                    </p>
                </div>
            </div>

            <Button
                type="submit"
                size="lg"
                class="w-full sm:w-auto"
                :disabled="form.processing"
            >
                <Spinner v-if="form.processing" />
                Finish setup
            </Button>
        </section>
    </form>
</template>
