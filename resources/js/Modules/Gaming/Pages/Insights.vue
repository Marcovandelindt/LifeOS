<script setup lang="ts">
    import AppLayout from '@/Layouts/AppLayout.vue'
    import UiCard from '@/Components/Ui/UiCard.vue'
    import UiChart from '@/Components/Ui/UiChart.vue'

    defineOptions({ layout: AppLayout })

    defineProps<{
        hoursPerMonth: { labels: string[]; values: number[] }
        weekdayActivity: { labels: string[]; values: number[] }
        trophiesPerMonth: { labels: string[]; values: number[] }
    }>()
</script>

<template>
    <div class="gaming-insights">
        <header class="gaming-insights__header">
            <h1 class="gaming-insights__title">Insights</h1>
        </header>

        <div class="gaming-insights__grid">
            <UiCard class="gaming-insights__card gaming-insights__card--wide">
                <h2 class="gaming-insights__section-title">Hours played per month</h2>
                <UiChart type="bar" :labels="hoursPerMonth.labels" :values="hoursPerMonth.values" :height="240" />
            </UiCard>

            <UiCard class="gaming-insights__card gaming-insights__card--wide">
                <h2 class="gaming-insights__section-title">Trophies earned per month</h2>
                <UiChart type="bar" :labels="trophiesPerMonth.labels" :values="trophiesPerMonth.values" :height="240" />
            </UiCard>

            <UiCard class="gaming-insights__card">
                <h2 class="gaming-insights__section-title">Sessions by day of week</h2>
                <UiChart type="bar" :labels="weekdayActivity.labels" :values="weekdayActivity.values" :height="220" />
            </UiCard>
        </div>
    </div>
</template>
