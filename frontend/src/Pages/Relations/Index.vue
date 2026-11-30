<template>
  <div class="space-y-5">
    <UiPageHeader
      title="Relations"
      description="Populate relations across collections and databases."
      :icon="LinkIcon"
    >
      <template #actions>
        <UiButton @click="run">
          <PlayIcon :size="14" />
          Populate
        </UiButton>
      </template>
    </UiPageHeader>

    <div class="grid lg:grid-cols-2 gap-4">
      <UiCard>
        <CardHeader>
          <CardTitle class="text-base font-semibold">Source</CardTitle>
        </CardHeader>
        <CardContent class="pt-0 space-y-3">
          <div class="grid grid-cols-2 gap-2">
            <UiInput v-model="db" placeholder="db" label="Database" />
            <UiInput v-model="col" placeholder="collection e.g. posts" label="Collection" />
          </div>
          <div class="block text-xs font-medium text-foreground mb-1.5">Relation Config</div>
          <UiInput v-model="localField" placeholder="local_field e.g. author_id" label="Local Field" />
          <UiInput v-model="foreign" placeholder="foreign e.g. app.users" label="Foreign" />
          <UiInput v-model="as" placeholder="as e.g. author (optional)" label="As" />
          <div class="block text-xs font-medium text-foreground mb-1.5">Filter</div>
          <UiTextarea v-model="filter" rows="3" placeholder="{}" label="Filter" class="font-mono text-sm" />
        </CardContent>
      </UiCard>

      <UiCard>
        <CardHeader class="flex items-center gap-2">
          <CardTitle class="text-base font-semibold flex items-center gap-2">
            <DatabaseIcon :size="14" />
            Output
          </CardTitle>
        </CardHeader>
        <CardContent class="pt-0 p-2">
          <div class="rounded-md border border-border bg-muted p-3 overflow-auto h-[300px]">
            <pre class="text-xs text-foreground font-mono whitespace-pre-wrap">{{ out }}</pre>
          </div>
        </CardContent>
      </UiCard>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import axios from 'axios'
import { Link as LinkIcon, Play as PlayIcon, Database as DatabaseIcon } from '@lucide/vue'
import { UiPageHeader, UiCard, UiBadge, UiButton, UiInput, UiTextarea } from '@/Components/UI'
import { CardHeader, CardTitle, CardContent } from '@/components/ui/card'

const db = ref('app')
const col = ref('posts')
const localField = ref('author_id')
const foreign = ref('app.users')
const as = ref('author')
const filter = ref('{}')
const out = ref('[]')

async function run() {
  const r = await axios.post(`/databases/${db.value}/collections/${col.value}/populate`, {
    filter: JSON.parse(filter.value || '{}'),
    local_field: localField.value,
    foreign: foreign.value,
    as: as.value || undefined
  })
  out.value = JSON.stringify(r.data.data, null, 2)
}
</script>
