<script setup lang="ts">
    import { DialogClose, DialogContent, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui'

    defineProps<{
        title: string
        open: boolean
    }>()

    defineEmits<{
        'update:open': [boolean]
    }>()
</script>

<template>
    <DialogRoot :open="open" @update:open="$emit('update:open', $event)">
        <DialogPortal>
            <DialogOverlay class="ui-modal__overlay" />
            <DialogContent class="ui-modal__panel">
                <div class="ui-modal__header">
                    <DialogTitle class="ui-modal__title">{{ title }}</DialogTitle>
                    <DialogClose class="ui-modal__close" aria-label="Sluiten">
                        <span aria-hidden="true">&times;</span>
                    </DialogClose>
                </div>
                <div class="ui-modal__body">
                    <slot />
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
