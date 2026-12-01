<script setup lang="ts">
    import VueApexCharts from 'vue3-apexcharts'
    import { computed } from 'vue'

    const props = defineProps<{
        type: 'bar' | 'line' | 'donut'
        labels: string[]
        values: number[]
        height?: number
    }>()

    const DONUT_COLORS = ['#7c5cfc', '#5c8ef5', '#3abfcc', '#5cd4a0', '#a8c880']

    const options = computed(() => {
        const base = {
            chart: {
                type: props.type,
                background: 'transparent',
                toolbar: { show: false },
                animations: { enabled: false },
                fontFamily: 'var(--font-sans)',
            },
            theme: { mode: 'dark' as const },
            dataLabels: { enabled: false },
            tooltip: { theme: 'dark' as const },
        }

        if (props.type === 'donut') {
            return {
                ...base,
                labels: props.labels,
                colors: DONUT_COLORS,
                legend: {
                    position: 'bottom' as const,
                    labels: { colors: 'var(--color-text-3)' },
                    fontSize: '11px',
                },
                plotOptions: {
                    pie: { donut: { size: '65%' } },
                },
                stroke: { width: 0 },
            }
        }

        return {
            ...base,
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
        }
    })

    const series = computed(() => (props.type === 'donut' ? props.values : [{ name: '', data: props.values }]))
</script>

<template>
    <VueApexCharts :type="type" :height="height ?? 220" :options="options" :series="series" />
</template>
