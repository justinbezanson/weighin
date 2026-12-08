<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Scale } from '@lucide/vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex min-h-svh flex-col bg-background text-foreground supports-[min-height:100dvh]:min-h-dvh"
    >
        <header class="mx-auto flex w-full max-w-4xl items-center px-6 py-6">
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
        </header>

        <main
            class="mx-auto flex w-full max-w-3xl flex-1 flex-col justify-center px-6 py-8 md:py-12"
        >
            <div class="mx-auto w-full max-w-2xl space-y-8">
                <div class="space-y-2">
                    <h1 class="text-2xl font-semibold tracking-tight">
                        {{ title }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        {{ description }}
                    </p>
                </div>

                <slot />
            </div>
        </main>
    </div>
</template>
