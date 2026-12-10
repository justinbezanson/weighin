<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { LayoutGrid, Ruler, Settings } from '@lucide/vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { dashboard } from '@/routes';
import { index as measurements } from '@/routes/measurements';
import { edit as editProfile } from '@/routes/profile';
import type { NavItem } from '@/types';

const items: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Measurements',
        href: measurements(),
        icon: Ruler,
    },
    {
        title: 'Settings',
        href: editProfile(),
        icon: Settings,
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <nav
        class="fixed inset-x-0 bottom-0 z-40 border-t border-sidebar-border/70 bg-background/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden"
        aria-label="Primary"
    >
        <ul class="mx-auto flex max-w-md items-stretch justify-around">
            <li v-for="item in items" :key="item.title" class="flex-1">
                <Link
                    :href="item.href"
                    :aria-current="
                        isCurrentOrParentUrl(item.href) ? 'page' : undefined
                    "
                    class="flex min-h-14 flex-col items-center justify-center gap-1 px-2 py-2 text-xs font-medium text-muted-foreground transition-colors hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-inset aria-[current=page]:text-primary"
                >
                    <component
                        :is="item.icon"
                        class="size-5"
                        aria-hidden="true"
                    />
                    <span>{{ item.title }}</span>
                </Link>
            </li>
        </ul>
    </nav>
</template>
