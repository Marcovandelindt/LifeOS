<script setup lang="ts">
    import UiCommandPalette from '@/Components/Ui/UiCommandPalette.vue'
    import { Link, usePage } from '@inertiajs/vue3'

    const page = usePage()

    interface NavItem {
        label: string
        url: string
        icon: string
    }

    const navigation = page.props.navigation as NavItem[]
</script>

<template>
    <div class="app-layout">
        <nav class="app-layout__nav" aria-label="Hoofdnavigatie">
            <div class="app-layout__nav-header">
                <span class="app-logo">LifeOS</span>
            </div>

            <ul class="app-layout__nav-items" role="list">
                <li v-for="item in navigation" :key="item.url">
                    <Link :href="item.url" class="nav-item" :class="{ 'nav-item--active': page.url === item.url }">
                        <svg
                            class="nav-item__icon"
                            aria-hidden="true"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.75"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" :d="item.icon" />
                        </svg>
                        <span class="nav-item__label">{{ item.label }}</span>
                    </Link>
                </li>
            </ul>

            <div class="app-layout__nav-footer" />
        </nav>

        <div class="app-layout__main">
            <header class="app-layout__topbar">
                <UiCommandPalette />
            </header>

            <main class="app-layout__content">
                <slot />
            </main>
        </div>
    </div>
</template>
