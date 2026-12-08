<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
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
import { edit, update } from '@/routes/preferences';

const props = defineProps<{
    preferences: {
        unit_preference: string | null;
        timezone: string | null;
    };
    timezones: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Preferences settings',
                href: edit(),
            },
        ],
    },
});

const form = useForm({
    unit_preference: resolveUnitPreference(props.preferences.unit_preference),
    timezone: resolveTimezone(props.preferences.timezone),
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

const hasChanges = computed(() => form.isDirty);

function submit(): void {
    form.patch(update().url, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Preferences settings" />

    <h1 class="sr-only">Preferences settings</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Preferences"
            description="Choose the units and timezone used throughout WeighIn"
        />

        <form class="space-y-6" @submit.prevent="submit">
            <section class="space-y-4" aria-labelledby="units-heading">
                <div class="space-y-1">
                    <h2 id="units-heading" class="text-sm font-medium">
                        Unit preference
                    </h2>
                    <p id="units-help" class="text-sm text-muted-foreground">
                        This changes how weight and body measurements are
                        displayed. Stored measurements are not changed.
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
                                <span
                                    class="block text-sm text-muted-foreground"
                                    >{{ option.description }}</span
                                >
                            </span>
                        </label>
                    </div>
                </fieldset>

                <div id="unit-error" aria-live="polite">
                    <InputError :message="form.errors.unit_preference" />
                </div>
            </section>

            <section class="space-y-4" aria-labelledby="timezone-heading">
                <div class="space-y-1">
                    <h2 id="timezone-heading" class="text-sm font-medium">
                        Timezone
                    </h2>
                    <p id="timezone-help" class="text-sm text-muted-foreground">
                        Your timezone decides which local day a measurement
                        belongs to. Existing measurement dates are kept as they
                        were recorded.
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

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <Button
                    type="submit"
                    :disabled="form.processing || !hasChanges"
                >
                    <Spinner v-if="form.processing" />
                    Save preferences
                </Button>
                <p
                    v-if="form.recentlySuccessful"
                    class="text-sm text-muted-foreground"
                    aria-live="polite"
                >
                    Saved.
                </p>
            </div>
        </form>
    </div>
</template>
