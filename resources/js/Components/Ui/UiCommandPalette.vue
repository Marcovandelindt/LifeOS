<script setup lang="ts">
    import { DialogClose, DialogContent, DialogOverlay, DialogPortal, DialogRoot, DialogTrigger } from 'reka-ui'
    import { onMounted, onUnmounted, ref } from 'vue'

    const open = ref(false)

    function onKeydown(event: KeyboardEvent): void {
        if ((event.ctrlKey || event.metaKey) && event.key === 'k') {
            event.preventDefault()
            open.value = !open.value
        }
    }

    onMounted(() => window.addEventListener('keydown', onKeydown))
    onUnmounted(() => window.removeEventListener('keydown', onKeydown))
</script>

<template>
    <DialogRoot v-model:open="open">
        <DialogTrigger as-child>
            <button class="command-palette-trigger" type="button" aria-label="Command palette openen (Ctrl+K)">
                <svg
                    class="command-palette-trigger__icon"
                    aria-hidden="true"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.75"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"
                    />
                </svg>
                <span class="command-palette-trigger__label">Zoeken...</span>
                <span class="command-palette-trigger__kbd" aria-hidden="true">
                    <kbd class="command-palette-trigger__key">Ctrl</kbd>
                    <kbd class="command-palette-trigger__key">K</kbd>
                </span>
            </button>
        </DialogTrigger>

        <DialogPortal>
            <DialogOverlay class="command-palette-overlay" />
            <DialogContent class="command-palette" aria-label="Command palette">
                <div class="command-palette__search">
                    <svg
                        class="command-palette__icon"
                        aria-hidden="true"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.75"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"
                        />
                    </svg>
                    <input
                        class="command-palette__input"
                        type="text"
                        placeholder="Zoek een pagina of actie..."
                        autofocus
                    />
                    <DialogClose as-child>
                        <button type="button" aria-label="Sluiten">
                            <kbd class="command-palette-trigger__key">Esc</kbd>
                        </button>
                    </DialogClose>
                </div>
                <p class="command-palette__empty">Typ om te zoeken — komt binnenkort.</p>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
