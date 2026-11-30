<script setup lang="ts">
    import VueApexCharts from 'vue3-apexcharts'
    import { computed } from 'vue'

    const props = defineProps<{
        type: 'bar' | 'line' | 'donut'
        labels: string[]
        values: number[]
        height?: number
    }>()

    const options = computed(() => ({
        chart: {
            type: props.type,
            background: 'transparent',
            toolbar: { show: false },
            animations: { enabled: false },
            fontFamily: 'var(--font-sans)',
        },
        theme: { mode: 'dark' as const },
        colors: ['#7c5cfc'],
        grid: {
            borderColor: 'rgb(255 255 255 / 8%)',
            strokeDashArray: 4,
        },
        xaxis: {
            categories: props.labels,
            labels: {
                style: { colors: 'var(--color-text-3)', fontSize: '11px' },
            },
            axisBorder: { show: false },
            axisTicks: { show: false },
        },
        yaxis: {
            labels: {
                style: { colors: 'var(--color-text-3)', fontSize: '11px' },
            },
        },
        plotOptions: {
            bar: {
                borderRadius: 4,
                columnWidth: '60%',
            },
        },
        dataLabels: { enabled: false },
        tooltip: {
            theme: 'dark' as const,
        },
    }))

    const series = computed(() => [{ name: '', data: props.values }])
</script>

<template>
    <VueApexCharts :type="type" :height="height ?? 220" :options="options" :series="series" />
</template>
