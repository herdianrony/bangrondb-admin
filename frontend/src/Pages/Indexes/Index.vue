<template>
  <div class="space-y-5">
    <UiPageHeader
      title="Indexes"
      description="Create indexes to optimize query performance"
      :icon="ZapIcon"
    >
      <template #actions>
        <UiButton @click="create">
          <PlusIcon :size="14" />
          Create Index
        </UiButton>
        <UiButton variant="ghost" @click="load">
          <RefreshCwIcon :size="14" />
          Refresh
        </UiButton>
      </template>
    </UiPageHeader>

    <UiCard :padding="false">
      <div class="p-4 border-b border-border flex flex-wrap gap-3 items-end">
        <UiInput v-model="db" placeholder="db" class="w-44" />
        <UiInput v-model="col" placeholder="collection" class="w-44" />
        <UiInput v-model="field" placeholder="field e.g. email / address.city" class="flex-1" />
        <UiInput v-model="idxName" placeholder="index name (optional)" class="w-48" />
      </div>
    </UiCard>

    <UiCard>
      <CardHeader>
        <CardTitle class="text-base font-semibold flex items-center gap-2">
          <ZapIcon :size="18" class="text-warning" />
          Indexes
        </CardTitle>
      </CardHeader>
      <CardContent class="pt-0 p-2">
        <div class="rounded-md border border-border bg-muted p-3 overflow-auto">
          <pre class="text-xs text-foreground font-mono whitespace-pre-wrap">{{ JSON.stringify(metrics, null, 2) }}</pre>
        </div>
      </CardContent>
    </UiCard>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import axios from 'axios'
import { Zap as ZapIcon, Plus as PlusIcon, RefreshCw as RefreshCwIcon } from '@lucide/vue'
import { UiPageHeader, UiCard, UiBadge, UiButton, UiInput } from '@/Components/UI'
import { CardHeader, CardTitle, CardContent } from '@/components/ui/card'

const db = ref('app')
const col = ref('users')
const field = ref('email')
const idxName = ref('')
const metrics = ref({})

async function load() {
  const r = await axios.get(`/databases/${db.value}/indexes`)
  metrics.value = r.data
}
async function create() {
  await axios.post(`/databases/${db.value}/collections/${col.value}/indexes`, { field: field.value, name: idxName.value || null })
  await load()
}
</script>
