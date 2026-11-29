<script setup lang="ts">
    import AppLayout from '@/Layouts/AppLayout.vue'
    import UiButton from '@/Components/Ui/UiButton.vue'
    import UiCard from '@/Components/Ui/UiCard.vue'
    import UiTabs from '@/Components/Ui/UiTabs.vue'
    import { useForm } from '@inertiajs/vue3'

    defineOptions({ layout: AppLayout })

    defineProps<{
        items: App.Modules.Sandbox.Data.SandboxItemData[]
    }>()

    const tabs = [
        { value: 'items', label: 'Items' },
        { value: 'info', label: 'Info' },
    ]

    const form = useForm({
        title: '',
        note: '',
    })

    function submit(): void {
        form.post('/sandbox', {
            onSuccess: () => form.reset(),
        })
    }
</script>

<template>
    <div class="sandbox">
        <header class="sandbox__header">
            <h1 class="sandbox__title">Sandbox</h1>
            <p class="sandbox__subtitle">Walking skeleton — bewijst dat alle lagen end-to-end werken.</p>
        </header>

        <form class="sandbox__form" @submit.prevent="submit">
            <div>
                <label class="sandbox__label" for="title">Titel</label>
                <input
                    id="title"
                    v-model="form.title"
                    class="sandbox__input"
                    type="text"
                    placeholder="Nieuw item..."
                    required
                />
            </div>
            <div>
                <label class="sandbox__label" for="note">Notitie</label>
                <textarea
                    id="note"
                    v-model="form.note"
                    class="sandbox__input"
                    placeholder="Optionele toelichting..."
                    rows="3"
                />
            </div>
            <div>
                <UiButton type="submit" :disabled="form.processing"> Toevoegen </UiButton>
            </div>
        </form>

        <UiTabs :tabs="tabs">
            <template #items>
                <p v-if="items.length === 0" class="sandbox__empty">
                    Nog geen items. Voeg er een toe via het formulier hierboven.
                </p>
                <div v-else class="sandbox__grid">
                    <UiCard v-for="item in items" :key="item.id">
                        <div class="sandbox__item">
                            <span class="sandbox__item-title">{{ item.title }}</span>
                            <span v-if="item.note" class="sandbox__item-note">{{ item.note }}</span>
                            <span class="sandbox__item-date">{{ item.createdAt }}</span>
                        </div>
                    </UiCard>
                </div>
            </template>

            <template #info>
                <UiCard>
                    <div class="ui-card__header">
                        <h2 class="ui-card__title">Over de Sandbox</h2>
                        <p class="ui-card__description">
                            Deze module bestaat puur als walking skeleton — het kleinste stuk dat alle lagen raakt.
                        </p>
                    </div>
                    <ul>
                        <li>ServiceProvider meldt zich aan bij ModuleRegistry</li>
                        <li>Migratie met ULID primary key</li>
                        <li>Model met Laravel 13 attributes</li>
                        <li>Data object met #[TypeScript] → gegenereerde types</li>
                        <li>Action in DB::transaction()</li>
                        <li>Controller: één query, één action, Inertia-response</li>
                        <li>Pest feature test per action</li>
                    </ul>
                </UiCard>
            </template>
        </UiTabs>
    </div>
</template>
