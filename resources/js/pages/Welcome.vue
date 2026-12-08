<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Activity,
    ArrowRight,
    Ruler,
    Scale,
    SlidersHorizontal,
} from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { dashboard, home, login, register } from '@/routes';

const features = [
    {
        icon: Scale,
        title: 'Weight, built in',
        description:
            'Record your weight in metric or imperial units and review it over time.',
    },
    {
        icon: Ruler,
        title: 'Measurements your way',
        description:
            'Track the body measurements that matter to you, from waist to biceps.',
    },
    {
        icon: SlidersHorizontal,
        title: 'Fits your routine',
        description:
            'Choose your units and timezone once, then log measurements in seconds.',
    },
] as const;
</script>

<template>
    <Head title="Track your measurements" />

    <div
        class="flex min-h-svh flex-col bg-background text-foreground supports-[min-height:100dvh]:min-h-dvh"
    >
        <header class="mx-auto w-full max-w-6xl px-6 py-6 md:px-8">
            <nav
                class="flex items-center justify-between gap-4"
                aria-label="Main"
            >
                <Link
                    :href="home()"
                    class="flex items-center gap-2 rounded-md font-semibold focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none"
                >
                    <span
                        class="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground"
                    >
                        <Scale class="size-5" aria-hidden="true" />
                    </span>
                    <span>WeighIn</span>
                </Link>

                <div class="flex items-center gap-2 sm:gap-3">
                    <template v-if="$page.props.auth.user">
                        <Button as-child>
                            <Link :href="dashboard()">Open app</Link>
                        </Button>
                    </template>
                    <template v-else>
                        <Button variant="ghost" as-child>
                            <Link :href="login()">Log in</Link>
                        </Button>
                        <Button as-child>
                            <Link :href="register()">Create account</Link>
                        </Button>
                    </template>
                </div>
            </nav>
        </header>

        <main class="flex-1">
            <section
                class="mx-auto grid w-full max-w-6xl gap-12 px-6 pt-10 pb-16 md:grid-cols-[1.1fr_0.9fr] md:items-center md:px-8 md:pt-20 md:pb-24"
            >
                <div class="max-w-xl space-y-6">
                    <div
                        class="inline-flex items-center gap-2 rounded-full border border-border bg-muted/50 px-3 py-1 text-xs font-medium text-muted-foreground"
                    >
                        <Activity class="size-3.5" aria-hidden="true" />
                        Simple, focused measurement tracking
                    </div>

                    <div class="space-y-5">
                        <h1
                            class="text-4xl font-semibold tracking-tight text-balance sm:text-5xl"
                        >
                            Track the measurements that matter to you.
                        </h1>
                        <p
                            class="max-w-lg text-base leading-7 text-muted-foreground sm:text-lg"
                        >
                            WeighIn keeps your weight and body measurements in
                            one calm place. No noise, no guesswork — just a
                            clear view of your progress in the units you use.
                        </p>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row">
                        <Button size="lg" as-child>
                            <Link :href="register()">
                                Get started
                                <ArrowRight class="size-4" aria-hidden="true" />
                            </Link>
                        </Button>
                        <Button size="lg" variant="outline" as-child>
                            <Link :href="login()"
                                >I already have an account</Link
                            >
                        </Button>
                    </div>
                </div>

                <div
                    class="relative overflow-hidden rounded-2xl border border-border bg-card p-6 shadow-sm"
                >
                    <div
                        class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-primary/70 via-primary/30 to-transparent"
                        aria-hidden="true"
                    ></div>
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium">This week</p>
                            <p class="text-xs text-muted-foreground">
                                A clearer picture of your progress
                            </p>
                        </div>
                        <span
                            class="flex size-10 items-center justify-center rounded-xl bg-primary/10 text-primary"
                        >
                            <Scale class="size-5" aria-hidden="true" />
                        </span>
                    </div>

                    <div class="mt-8 space-y-5">
                        <div
                            v-for="measurement in [
                                { label: 'Weight', value: '—', width: '68%' },
                                { label: 'Waist', value: '—', width: '52%' },
                                { label: 'Chest', value: '—', width: '44%' },
                            ]"
                            :key="measurement.label"
                            class="space-y-2"
                        >
                            <div
                                class="flex items-baseline justify-between text-sm"
                            >
                                <span class="font-medium">{{
                                    measurement.label
                                }}</span>
                                <span class="text-muted-foreground">{{
                                    measurement.value
                                }}</span>
                            </div>
                            <div
                                class="h-2 overflow-hidden rounded-full bg-muted"
                                role="presentation"
                            >
                                <div
                                    class="h-full rounded-full bg-primary/40"
                                    :style="{ width: measurement.width }"
                                ></div>
                            </div>
                        </div>
                    </div>

                    <p class="mt-8 text-xs text-muted-foreground">
                        Your first entries appear here after you finish setup.
                    </p>
                </div>
            </section>

            <section
                class="border-t border-border bg-muted/30"
                aria-labelledby="features-heading"
            >
                <div
                    class="mx-auto w-full max-w-6xl px-6 py-16 md:px-8 md:py-20"
                >
                    <div class="max-w-2xl space-y-3">
                        <h2
                            id="features-heading"
                            class="text-2xl font-semibold tracking-tight"
                        >
                            Everything you need, nothing you don't
                        </h2>
                        <p class="text-sm leading-6 text-muted-foreground">
                            WeighIn is built around a simple daily habit:
                            measure, record, and move on with your day.
                        </p>
                    </div>

                    <div class="mt-10 grid gap-4 md:grid-cols-3">
                        <article
                            v-for="feature in features"
                            :key="feature.title"
                            class="rounded-xl border border-border bg-background p-6"
                        >
                            <span
                                class="flex size-10 items-center justify-center rounded-lg bg-primary/10 text-primary"
                            >
                                <component
                                    :is="feature.icon"
                                    class="size-5"
                                    aria-hidden="true"
                                />
                            </span>
                            <h3 class="mt-4 font-medium">
                                {{ feature.title }}
                            </h3>
                            <p
                                class="mt-2 text-sm leading-6 text-muted-foreground"
                            >
                                {{ feature.description }}
                            </p>
                        </article>
                    </div>
                </div>
            </section>

            <section class="mx-auto w-full max-w-6xl px-6 py-16 md:px-8">
                <div
                    class="flex flex-col items-start justify-between gap-6 rounded-2xl border border-border bg-card p-8 md:flex-row md:items-center"
                >
                    <div class="space-y-2">
                        <h2 class="text-xl font-semibold tracking-tight">
                            Ready to start?
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            Create an account and finish a short setup in under
                            a minute.
                        </p>
                    </div>
                    <Button size="lg" as-child>
                        <Link :href="register()">
                            Create your account
                            <ArrowRight class="size-4" aria-hidden="true" />
                        </Link>
                    </Button>
                </div>
            </section>
        </main>

        <footer class="border-t border-border">
            <div
                class="mx-auto flex w-full max-w-6xl flex-col items-start justify-between gap-3 px-6 py-6 text-sm text-muted-foreground sm:flex-row sm:items-center md:px-8"
            >
                <p>&copy; {{ new Date().getFullYear() }} WeighIn</p>
                <p>Measurements, kept simple.</p>
            </div>
        </footer>
    </div>
</template>
