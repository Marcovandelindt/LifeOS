<script setup lang="ts">
    import AppLayout from '@/Layouts/AppLayout.vue'
    import UiButton from '@/Components/Ui/UiButton.vue'
    import UiCard from '@/Components/Ui/UiCard.vue'
    import UiChart from '@/Components/Ui/UiChart.vue'
    import UiTabs from '@/Components/Ui/UiTabs.vue'
    import UiTooltip from '@/Components/Ui/UiTooltip.vue'
    import { Link, router } from '@inertiajs/vue3'
    import { computed, ref } from 'vue'

    type GameData = App.Modules.Gaming.Data.GameData
    type TrophyData = App.Modules.Gaming.Data.TrophyData
    type PlaySessionData = App.Modules.Gaming.Data.PlaySessionData
    type GameStatsData = App.Modules.Gaming.Data.GameStatsData

    defineOptions({ layout: AppLayout })

    const props = defineProps<{
        game: GameData
        trophies: TrophyData[]
        sessions: PlaySessionData[]
        stats: GameStatsData
    }>()

    const tabs = [
        { value: 'overview', label: 'Overview' },
        { value: 'trophies', label: 'Trophies' },
        { value: 'sessions', label: 'Sessions' },
        { value: 'stats', label: 'Stats' },
    ]

    function formatDuration(minutes: number): string {
        const h = Math.floor(minutes / 60)
        const m = minutes % 60
        if (h === 0) return `${m}m`
        return m === 0 ? `${h}h` : `${h}h ${m}m`
    }

    type TrophyFilter = 'all' | 'earned' | 'unearned'
    const trophyFilter = ref<TrophyFilter>('all')
    const filteredTrophies = computed(() => {
        if (trophyFilter.value === 'earned') return props.trophies.filter((t) => t.isEarned)
        if (trophyFilter.value === 'unearned') return props.trophies.filter((t) => !t.isEarned)
        return props.trophies
    })

    const syncingTrophies = ref(false)
    const fetchingCover = ref(false)

    function syncTrophies(): void {
        router.post(
            `/gaming/${props.game.id}/trophies`,
            {},
            {
                onStart: () => {
                    syncingTrophies.value = true
                },
                onFinish: () => {
                    syncingTrophies.value = false
                },
            },
        )
    }

    function fetchCover(): void {
        router.post(
            `/gaming/${props.game.id}/cover`,
            {},
            {
                onStart: () => {
                    fetchingCover.value = true
                },
                onFinish: () => {
                    fetchingCover.value = false
                },
            },
        )
    }

    function formatSessionTooltip(dateStr: string | null, durationMinutes: number | null): string {
        if (!dateStr) return ''
        const start = new Date(dateStr)
        const date = start.toLocaleDateString('en-GB', {
            timeZone: 'Europe/Amsterdam',
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        })
        const startTime = start.toLocaleTimeString('en-GB', {
            timeZone: 'Europe/Amsterdam',
            hour: '2-digit',
            minute: '2-digit',
        })
        if (durationMinutes === null) return `${date}, ${startTime}`
        const end = new Date(start.getTime() + durationMinutes * 60 * 1000)
        const endTime = end.toLocaleTimeString('en-GB', {
            timeZone: 'Europe/Amsterdam',
            hour: '2-digit',
            minute: '2-digit',
        })
        return `${date}, ${startTime} – ${endTime}`
    }

    function formatDate(dateStr: string | null): string {
        if (!dateStr) return '—'
        return new Date(dateStr).toLocaleDateString('nl-NL', {
            timeZone: 'Europe/Amsterdam',
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        })
    }

    function formatTime(dateStr: string | null): string {
        if (!dateStr) return '—'
        return new Date(dateStr).toLocaleTimeString('nl-NL', {
            timeZone: 'Europe/Amsterdam',
            hour: '2-digit',
            minute: '2-digit',
        })
    }
</script>

<template>
    <div class="game-show">
        <div class="game-show__back">
            <Link href="/gaming" class="game-show__back-link">← Games</Link>
            <Link :href="`/gaming/${game.id}/edit`" class="game-show__edit-link">Edit</Link>
        </div>

        <div class="game-show__hero">
            <div class="game-show__cover">
                <img v-if="game.imageUrl" :src="game.imageUrl" :alt="game.name" />
                <div v-else class="game-show__cover--placeholder" aria-hidden="true" />
            </div>

            <div class="game-show__info">
                <div class="game-show__badges">
                    <span class="game-show__platform">{{ game.platform }}</span>
                    <span
                        v-if="game.backlogStatus"
                        :class="['game-show__status', `game-show__status--${game.backlogStatus}`]"
                    >
                        {{ game.backlogStatus }}
                    </span>
                </div>

                <h1 class="game-show__title">{{ game.name }}</h1>

                <div class="game-show__stats">
                    <div class="game-show__stat">
                        <span class="game-show__stat-value">{{ game.hours.toFixed(1) }}h</span>
                        <span class="game-show__stat-label">played</span>
                    </div>
                    <div class="game-show__stat">
                        <span class="game-show__stat-value">{{ game.sessionCount }}</span>
                        <span class="game-show__stat-label">sessions</span>
                    </div>
                    <div v-if="game.trophyCount > 0" class="game-show__stat">
                        <span class="game-show__stat-value">{{ game.trophyEarnedCount }}/{{ game.trophyCount }}</span>
                        <span class="game-show__stat-label">trophies</span>
                    </div>
                </div>

                <div v-if="game.trophyCount > 0" class="game-show__progress">
                    <div class="game-show__progress-bar">
                        <div
                            class="game-show__progress-fill"
                            :style="{ '--progress': `${game.completionPercentage}%` }"
                            role="progressbar"
                            :aria-valuenow="game.completionPercentage"
                            aria-valuemin="0"
                            aria-valuemax="100"
                        />
                    </div>
                    <span class="game-show__progress-pct">{{ game.completionPercentage }}%</span>
                </div>

                <p v-if="game.lastPlayedOn" class="game-show__last-played">
                    Last played {{ formatDate(game.lastPlayedOn) }}
                </p>

                <div class="game-show__actions">
                    <UiButton variant="secondary" size="sm" :disabled="syncingTrophies" @click="syncTrophies">
                        {{ syncingTrophies ? 'Queued…' : 'Sync trophies' }}
                    </UiButton>
                    <UiButton variant="secondary" size="sm" :disabled="fetchingCover" @click="fetchCover">
                        {{ fetchingCover ? 'Queued…' : 'Fetch cover' }}
                    </UiButton>
                </div>
            </div>
        </div>

        <UiTabs :tabs="tabs" default-value="trophies">
            <template #overview>
                <UiCard>
                    <div class="game-show__overview">
                        <div v-if="game.notes" class="game-show__notes">
                            <h2 class="game-show__section-title">Notes</h2>
                            <p>{{ game.notes }}</p>
                        </div>

                        <div v-if="game.userRating !== null || game.criticRating !== null" class="game-show__ratings">
                            <div v-if="game.userRating !== null" class="game-show__rating">
                                <span class="game-show__rating-label">My rating</span>
                                <span class="game-show__rating-value">{{ game.userRating }}/10</span>
                            </div>
                            <div v-if="game.criticRating !== null" class="game-show__rating">
                                <span class="game-show__rating-label">Critic score</span>
                                <span class="game-show__rating-value">{{ game.criticRating }}</span>
                            </div>
                        </div>

                        <p
                            v-if="!game.notes && game.userRating === null && game.criticRating === null"
                            class="game-show__empty"
                        >
                            No overview details yet.
                        </p>
                    </div>
                </UiCard>
            </template>

            <template #trophies>
                <p v-if="trophies.length === 0" class="game-show__empty">No trophies synced yet.</p>
                <template v-else>
                    <div class="trophy-filter" role="group" aria-label="Filter trophies">
                        <button
                            class="trophy-filter__btn"
                            :class="{ 'trophy-filter__btn--active': trophyFilter === 'all' }"
                            type="button"
                            @click="trophyFilter = 'all'"
                        >
                            All ({{ trophies.length }})
                        </button>
                        <button
                            class="trophy-filter__btn"
                            :class="{ 'trophy-filter__btn--active': trophyFilter === 'earned' }"
                            type="button"
                            @click="trophyFilter = 'earned'"
                        >
                            Earned ({{ trophies.filter((t) => t.isEarned).length }})
                        </button>
                        <button
                            class="trophy-filter__btn"
                            :class="{ 'trophy-filter__btn--active': trophyFilter === 'unearned' }"
                            type="button"
                            @click="trophyFilter = 'unearned'"
                        >
                            Not earned ({{ trophies.filter((t) => !t.isEarned).length }})
                        </button>
                    </div>
                    <div class="trophy-grid">
                        <div
                            v-for="trophy in filteredTrophies"
                            :key="trophy.id"
                            class="trophy-item"
                            :class="[`trophy-item--${trophy.type}`, { 'trophy-item--earned': trophy.isEarned }]"
                        >
                            <div class="trophy-item__icon">
                                <img v-if="trophy.iconUrl" :src="trophy.iconUrl" :alt="trophy.name" loading="lazy" />
                            </div>
                            <div class="trophy-item__content">
                                <span class="trophy-item__name">{{ trophy.name }}</span>
                                <span v-if="trophy.detail" class="trophy-item__detail">
                                    {{ trophy.detail }}
                                </span>
                                <span v-if="trophy.isEarned" class="trophy-item__earned-at">
                                    {{ formatDate(trophy.earnedAt) }}, {{ formatTime(trophy.earnedAt) }}
                                </span>
                                <span v-if="trophy.earnedRate !== null" class="trophy-item__rate">
                                    {{ trophy.earnedRate.toFixed(1) }}% of players got this
                                </span>
                            </div>
                            <span class="trophy-item__type">{{ trophy.type }}</span>
                        </div>
                    </div>
                </template>
            </template>

            <template #sessions>
                <p v-if="sessions.length === 0" class="game-show__empty">No sessions recorded yet.</p>
                <div v-else class="session-list">
                    <div v-for="session in sessions" :key="session.id" class="session-row">
                        <div class="session-row__when">
                            <span class="session-row__date">{{ formatDate(session.startedAt) }}</span>
                            <span class="session-row__time">
                                {{ formatTime(session.startedAt) }} – {{ formatTime(session.endedAt) }}
                            </span>
                        </div>
                        <span class="session-row__duration">{{ formatDuration(session.durationMinutes) }}</span>
                        <span class="session-row__platform">{{ session.platform }}</span>
                    </div>
                </div>
            </template>
            <template #stats>
                <div class="game-stats">
                    <UiCard>
                        <h2 class="game-show__section-title">Sessions</h2>

                        <p v-if="sessions.length === 0" class="game-show__empty">No sessions recorded yet.</p>

                        <template v-else>
                            <div class="game-stats__kpis">
                                <UiTooltip
                                    :content="
                                        formatSessionTooltip(stats.shortestSessionAt, stats.shortestSessionMinutes)
                                    "
                                >
                                    <div class="game-stats__kpi" tabindex="0">
                                        <span class="game-stats__kpi-value">
                                            {{
                                                stats.shortestSessionMinutes !== null
                                                    ? formatDuration(stats.shortestSessionMinutes)
                                                    : '—'
                                            }}
                                        </span>
                                        <span class="game-stats__kpi-label">Shortest</span>
                                    </div>
                                </UiTooltip>
                                <div class="game-stats__kpi">
                                    <span class="game-stats__kpi-value">
                                        {{
                                            stats.avgSessionMinutes !== null
                                                ? formatDuration(stats.avgSessionMinutes)
                                                : '—'
                                        }}
                                    </span>
                                    <span class="game-stats__kpi-label">Average</span>
                                </div>
                                <UiTooltip
                                    :content="formatSessionTooltip(stats.longestSessionAt, stats.longestSessionMinutes)"
                                >
                                    <div class="game-stats__kpi" tabindex="0">
                                        <span class="game-stats__kpi-value">
                                            {{
                                                stats.longestSessionMinutes !== null
                                                    ? formatDuration(stats.longestSessionMinutes)
                                                    : '—'
                                            }}
                                        </span>
                                        <span class="game-stats__kpi-label">Longest</span>
                                    </div>
                                </UiTooltip>
                            </div>

                            <div class="game-stats__charts">
                                <div class="game-stats__chart-block">
                                    <p class="game-stats__chart-title">Hours per month</p>
                                    <UiChart
                                        type="bar"
                                        :labels="stats.hoursPerMonth.labels"
                                        :values="stats.hoursPerMonth.values"
                                        :height="160"
                                    />
                                </div>
                                <div class="game-stats__chart-block">
                                    <p class="game-stats__chart-title">Sessions by day</p>
                                    <UiChart
                                        type="bar"
                                        :labels="stats.weekdayActivity.labels"
                                        :values="stats.weekdayActivity.values"
                                        :height="160"
                                    />
                                </div>
                            </div>
                        </template>
                    </UiCard>

                    <UiCard v-if="game.trophyCount > 0">
                        <h2 class="game-show__section-title">Trophies</h2>

                        <div class="game-stats__kpis">
                            <div class="game-stats__kpi">
                                <span class="game-stats__kpi-value">{{ stats.trophiesPerHour.toFixed(2) }}</span>
                                <span class="game-stats__kpi-label">per hour</span>
                            </div>
                        </div>

                        <div class="game-stats__trophy-cols">
                            <div v-if="stats.rarityDistribution.labels.length > 0">
                                <p class="game-stats__chart-title">Earned by rarity</p>
                                <UiChart
                                    type="donut"
                                    :labels="stats.rarityDistribution.labels"
                                    :values="stats.rarityDistribution.values"
                                    :height="220"
                                />
                            </div>

                            <div v-if="stats.hardestEarnedTrophies.length > 0">
                                <p class="game-stats__chart-title">Hardest earned</p>
                                <div class="hardest-trophy-list">
                                    <div
                                        v-for="trophy in stats.hardestEarnedTrophies"
                                        :key="trophy.name"
                                        class="hardest-trophy"
                                        :class="`hardest-trophy--${trophy.type}`"
                                    >
                                        <span class="hardest-trophy__name">{{ trophy.name }}</span>
                                        <span class="hardest-trophy__rate">{{ trophy.earnedRate.toFixed(1) }}%</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </UiCard>
                </div>
            </template>
        </UiTabs>
    </div>
</template>
