<script setup lang="ts">
    import AppLayout from '@/Layouts/AppLayout.vue'

    defineOptions({ layout: AppLayout })
</script>

<template>
    <div class="dashboard">
        <header class="dashboard__header">
            <h1 class="dashboard__title">Dashboard</h1>
            <p class="dashboard__subtitle">Welkom terug, Marco.</p>
        </header>

        <div class="dashboard__grid">
            <div class="dashboard__card">
                <p class="dashboard__card-label">Modules</p>
                <p class="dashboard__card-value">0</p>
            </div>
        </div>
    </div>
</template>
