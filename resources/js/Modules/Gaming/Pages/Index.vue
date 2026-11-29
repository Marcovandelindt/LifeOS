<script setup lang="ts">
    import AppLayout from '@/Layouts/AppLayout.vue'
    import { Link, router } from '@inertiajs/vue3'

    type GameData = App.Modules.Gaming.Data.GameData
    type Platform = App.Modules.Gaming.Enums.Platform
    type BacklogStatus = App.Modules.Gaming.Enums.BacklogStatus

    defineOptions({ layout: AppLayout })

    const props = defineProps<{
        games: GameData[]
        filters: {
            platform: string | null
            backlogStatus: string | null
        }
    }>()

    const platforms: { value: Platform | null; label: string }[] = [
        { value: null, label: 'All' },
        { value: 'PS3', label: 'PS3' },
        { value: 'PS4', label: 'PS4' },
        { value: 'PS5', label: 'PS5' },
        { value: 'PSVita', label: 'PS Vita' },
        { value: 'Steam', label: 'Steam' },
        { value: 'Switch', label: 'Switch' },
    ]

    const statuses: { value: BacklogStatus | null; label: string }[] = [
        { value: null, label: 'All' },
        { value: 'playing', label: 'Playing' },
        { value: 'backlog', label: 'Backlog' },
        { value: 'completed', label: 'Completed' },
        { value: 'dropped', label: 'Dropped' },
        { value: 'wishlist', label: 'Wishlist' },
    ]

    function applyFilter(key: 'platform' | 'backlogStatus', value: string | null): void {
        router.get(
            '/gaming',
            {
                platform: key === 'platform' ? (value ?? undefined) : (props.filters.platform ?? undefined),
                backlog_status:
                    key === 'backlogStatus' ? (value ?? undefined) : (props.filters.backlogStatus ?? undefined),
            },
            { preserveState: true, replace: true },
        )
    }

    function formatHours(hours: number): string {
        if (hours < 1) return `${Math.round(hours * 60)}m`
        return `${hours.toFixed(1)}h`
    }
</script>

<template>
    <div class="gaming-index">
        <header class="gaming-index__header">
            <h1 class="gaming-index__title">Games</h1>
            <span class="gaming-index__count">{{ games.length }}</span>
        </header>

        <div class="gaming-index__filters">
            <div class="gaming-index__filter-group" role="group" aria-label="Filter by platform">
                <button
                    v-for="p in platforms"
                    :key="p.value ?? 'all-platforms'"
                    class="gaming-index__filter-btn"
                    :class="{ 'gaming-index__filter-btn--active': filters.platform === p.value }"
                    type="button"
                    @click="applyFilter('platform', p.value)"
                >
                    {{ p.label }}
                </button>
            </div>

            <div class="gaming-index__filter-group" role="group" aria-label="Filter by status">
                <button
                    v-for="s in statuses"
                    :key="s.value ?? 'all-statuses'"
                    class="gaming-index__filter-btn"
                    :class="{ 'gaming-index__filter-btn--active': filters.backlogStatus === s.value }"
                    type="button"
                    @click="applyFilter('backlogStatus', s.value)"
                >
                    {{ s.label }}
                </button>
            </div>
        </div>

        <p v-if="games.length === 0" class="gaming-index__empty">No games found.</p>

        <div v-else class="gaming-index__grid">
            <Link
                v-for="game in games"
                :key="game.id"
                :href="`/gaming/${game.id}`"
                class="game-card"
                :class="{ 'game-card--completed': game.completedAt !== null }"
            >
                <div class="game-card__cover">
                    <img v-if="game.imageUrl" :src="game.imageUrl" :alt="game.name" loading="lazy" />
                    <div v-else class="game-card__cover--placeholder" aria-hidden="true" />
                </div>
                <div class="game-card__body">
                    <span class="game-card__platform">{{ game.platform }}</span>
                    <span class="game-card__name">{{ game.name }}</span>
                    <div class="game-card__meta">
                        <span class="game-card__stat">{{ formatHours(game.hours) }}</span>
                        <span v-if="game.trophyCount > 0" class="game-card__stat">
                            {{ game.trophyEarnedCount }}/{{ game.trophyCount }} trophies
                        </span>
                        <span
                            v-if="game.completedAt"
                            class="game-card__badge game-card__badge--platinum"
                            title="Platinum"
                        >
                            ✓
                        </span>
                    </div>
                </div>
            </Link>
        </div>
    </div>
</template>
