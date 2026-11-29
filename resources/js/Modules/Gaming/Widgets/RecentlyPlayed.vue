<script setup lang="ts">
    import { Link } from '@inertiajs/vue3'

    type GameData = App.Modules.Gaming.Data.GameData

    defineProps<{
        games: GameData[]
    }>()

    function formatHours(hours: number): string {
        if (hours < 1) return `${Math.round(hours * 60)}m`
        return `${hours.toFixed(1)}h`
    }
</script>

<template>
    <div class="gaming-widget">
        <h2 class="gaming-widget__title">Recently Played</h2>
        <ul v-if="games.length > 0" class="gaming-widget__list">
            <li v-for="game in games" :key="game.id">
                <Link :href="`/gaming/${game.id}`" class="gaming-widget__link">
                    <div class="gaming-widget__cover">
                        <img v-if="game.imageUrl" :src="game.imageUrl" :alt="game.name" loading="lazy" />
                    </div>
                    <div class="gaming-widget__info">
                        <span class="gaming-widget__name">{{ game.name }}</span>
                        <span class="gaming-widget__meta"> {{ formatHours(game.hours) }} · {{ game.platform }} </span>
                    </div>
                </Link>
            </li>
        </ul>
        <p v-else class="gaming-widget__empty">No games played yet.</p>
    </div>
</template>
