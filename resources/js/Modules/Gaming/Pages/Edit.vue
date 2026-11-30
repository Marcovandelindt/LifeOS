<script setup lang="ts">
    import AppLayout from '@/Layouts/AppLayout.vue'
    import UiButton from '@/Components/Ui/UiButton.vue'
    import { Link, useForm } from '@inertiajs/vue3'
    import { computed, ref } from 'vue'

    type GameData = App.Modules.Gaming.Data.GameData

    defineOptions({ layout: AppLayout })

    const props = defineProps<{
        game: GameData
    }>()

    const form = useForm({
        coverFile: null as File | null,
        imageUrl: props.game.imageUrl ?? '',
        price: props.game.price ?? null,
        userRating: props.game.userRating ?? null,
    })

    const filePreview = ref<string | null>(null)

    const coverPreview = computed(() => filePreview.value ?? form.imageUrl ?? null)

    function onFileChange(e: Event): void {
        const file = (e.target as HTMLInputElement).files?.[0] ?? null
        form.coverFile = file
        filePreview.value = file ? URL.createObjectURL(file) : null
    }

    function submit(): void {
        form.put(`/gaming/${props.game.id}`)
    }
</script>

<template>
    <div class="game-edit">
        <div class="game-edit__back">
            <Link :href="`/gaming/${game.id}`" class="game-edit__back-link">← {{ game.name }}</Link>
        </div>

        <h1 class="game-edit__title">Edit game</h1>

        <form class="game-edit__form" @submit.prevent="submit">
            <div class="game-edit__field">
                <span class="game-edit__label">Cover</span>

                <div class="game-edit__cover-row">
                    <img
                        v-if="coverPreview"
                        :src="coverPreview"
                        alt="Cover preview"
                        class="game-edit__cover-preview"
                    />
                    <div v-else class="game-edit__cover-placeholder" aria-hidden="true" />

                    <div class="game-edit__cover-inputs">
                        <label for="coverFile" class="game-edit__upload-btn">
                            {{ form.coverFile ? form.coverFile.name : 'Upload image…' }}
                            <input
                                id="coverFile"
                                type="file"
                                accept="image/*"
                                class="game-edit__file-input"
                                @change="onFileChange"
                            />
                        </label>
                        <p v-if="form.errors.coverFile" class="game-edit__error">{{ form.errors.coverFile }}</p>

                        <div class="game-edit__or">or</div>

                        <input
                            id="imageUrl"
                            v-model="form.imageUrl"
                            type="url"
                            class="game-edit__input"
                            placeholder="https://…"
                            :disabled="!!form.coverFile"
                        />
                        <p v-if="form.errors.imageUrl" class="game-edit__error">{{ form.errors.imageUrl }}</p>
                    </div>
                </div>
            </div>

            <div class="game-edit__field">
                <label for="price" class="game-edit__label">Price paid (€)</label>
                <input
                    id="price"
                    v-model.number="form.price"
                    type="number"
                    min="0"
                    step="0.01"
                    class="game-edit__input game-edit__input--narrow"
                    placeholder="0.00"
                />
                <p v-if="form.errors.price" class="game-edit__error">{{ form.errors.price }}</p>
            </div>

            <div class="game-edit__field">
                <label for="userRating" class="game-edit__label">My rating (1–10)</label>
                <input
                    id="userRating"
                    v-model.number="form.userRating"
                    type="number"
                    min="1"
                    max="10"
                    class="game-edit__input game-edit__input--narrow"
                    placeholder="—"
                />
                <p v-if="form.errors.userRating" class="game-edit__error">{{ form.errors.userRating }}</p>
            </div>

            <div class="game-edit__actions">
                <UiButton type="submit" :disabled="form.processing">Save</UiButton>
                <Link :href="`/gaming/${game.id}`" class="game-edit__cancel">Cancel</Link>
            </div>
        </form>
    </div>
</template>
