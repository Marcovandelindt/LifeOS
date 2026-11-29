<script setup lang="ts">
    import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui'

    defineProps<{
        tabs: { value: string; label: string }[]
        defaultValue?: string
    }>()
</script>

<template>
    <TabsRoot :default-value="defaultValue ?? tabs[0]?.value">
        <TabsList class="ui-tabs__list" aria-label="Tabbladen">
            <TabsTrigger v-for="tab in tabs" :key="tab.value" class="ui-tabs__trigger" :value="tab.value">
                {{ tab.label }}
            </TabsTrigger>
        </TabsList>

        <TabsContent v-for="tab in tabs" :key="tab.value" class="ui-tabs__content" :value="tab.value">
            <slot :name="tab.value" />
        </TabsContent>
    </TabsRoot>
</template>
