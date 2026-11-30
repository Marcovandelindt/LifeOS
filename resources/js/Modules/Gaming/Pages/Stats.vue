<script setup lang="ts">
    import AppLayout from '@/Layouts/AppLayout.vue'
    import { Link } from '@inertiajs/vue3'

    type GameData = App.Modules.Gaming.Data.GameData

    defineOptions({ layout: AppLayout })

    defineProps<{
        totalGames: number
        completedGames: number
        totalHours: number
        totalTrophies: number
        totalEarnedTrophies: number
        platformBreakdown: { platform: string; label: string; games: number; hours: number }[]
        recentlyPlayed: GameData[]
    }>()

    function formatHours(hours: number): string {
        if (hours < 1) return `${Math.round(hours * 60)}m`
        return `${hours.toFixed(1)}h`
    }

    function formatLastPlayed(game: GameData): string {
        const raw = game.lastSessionAt ?? game.lastPlayedOn
        if (!raw) return ''
        const d = new Date(raw)
        return d.toLocaleString('nl-NL', {
            timeZone: 'Europe/Amsterdam',
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        })
    }
</script>

<template>
    <div class="gaming-stats">
        <header class="gaming-stats__header">
            <h1 class="gaming-stats__title">Stats</h1>
        </header>

        <div class="gaming-stats__cards">
            <div class="stat-card">
                <span class="stat-card__value">{{ totalGames }}</span>
                <span class="stat-card__label">Games</span>
            </div>
            <div class="stat-card">
                <span class="stat-card__value">{{ completedGames }}</span>
                <span class="stat-card__label">Completed</span>
            </div>
            <div class="stat-card">
                <span class="stat-card__value">{{ totalHours }}h</span>
                <span class="stat-card__label">Hours played</span>
            </div>
            <div class="stat-card">
                <span class="stat-card__value">{{ totalEarnedTrophies }}/{{ totalTrophies }}</span>
                <span class="stat-card__label">Trophies</span>
            </div>
        </div>

        <div class="gaming-stats__sections">
            <div class="gaming-stats__section">
                <h2 class="gaming-stats__section-title">By platform</h2>
                <div v-if="platformBreakdown.length === 0" class="gaming-stats__empty">No data yet.</div>
                <div v-else class="platform-breakdown">
                    <div v-for="p in platformBreakdown" :key="p.platform" class="platform-row">
                        <span class="platform-row__label">{{ p.label }}</span>
                        <span class="platform-row__games">{{ p.games }} games</span>
                        <span class="platform-row__hours">{{ formatHours(p.hours) }}</span>
                    </div>
                </div>
            </div>

            <div class="gaming-stats__section">
                <h2 class="gaming-stats__section-title">Recently played</h2>
                <div v-if="recentlyPlayed.length === 0" class="gaming-stats__empty">No games played yet.</div>
                <div v-else class="gaming-stats__recent">
                    <Link
                        v-for="game in recentlyPlayed"
                        :key="game.id"
                        :href="`/gaming/${game.id}`"
                        class="gaming-stats__recent-game"
                    >
                        <div class="gaming-stats__recent-cover">
                            <img v-if="game.imageUrl" :src="game.imageUrl" :alt="game.name" loading="lazy" />
                        </div>
                        <div class="gaming-stats__recent-info">
                            <span class="gaming-stats__recent-name">{{ game.name }}</span>
                            <span class="gaming-stats__recent-meta">
                                {{ formatHours(game.hours) }} · {{ game.platform }}
                            </span>
                            <span v-if="formatLastPlayed(game)" class="gaming-stats__recent-date">
                                {{ formatLastPlayed(game) }}
                            </span>
                        </div>
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
