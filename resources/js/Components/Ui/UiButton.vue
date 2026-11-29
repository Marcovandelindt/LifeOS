<script setup lang="ts">
    withDefaults(
        defineProps<{
            variant?: 'primary' | 'secondary' | 'ghost' | 'danger'
            size?: 'sm' | 'md' | 'lg'
            icon?: boolean
            disabled?: boolean
            type?: 'button' | 'submit' | 'reset'
        }>(),
        {
            variant: 'primary',
            size: 'md',
            icon: false,
            disabled: false,
            type: 'button',
        },
    )
</script>

<template>
    <button
        class="ui-button"
        :class="[`ui-button--${variant}`, size !== 'md' && `ui-button--${size}`, icon && 'ui-button--icon']"
        :type="type"
        :disabled="disabled"
    >
        <slot />
    </button>
</template>
