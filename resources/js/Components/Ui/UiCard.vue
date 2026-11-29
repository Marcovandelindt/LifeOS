<script setup lang="ts">
    defineProps<{
        interactive?: boolean
        size?: 'sm' | 'md' | 'lg'
    }>()
</script>

<template>
    <div class="ui-card" :class="[interactive && 'ui-card--interactive', size && size !== 'md' && `ui-card--${size}`]">
        <slot />
    </div>
</template>
