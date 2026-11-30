<template>
  <div class="space-y-5">
    <UiPageHeader
      title="Hooks"
      description="6 lifecycle events available per collection"
      :icon="AnchorIcon"
    >
      <template #actions>
        <div class="flex items-end gap-2">
          <UiInput v-model="db" placeholder="db" class="w-36" />
          <UiInput v-model="col" placeholder="collection" class="w-44" />
          <UiButton @click="load">
            <RefreshCwIcon :size="14" />
            Load
          </UiButton>
        </div>
      </template>
    </UiPageHeader>

    <UiCard>
      <CardContent class="p-4">
        <div class="text-sm text-foreground">6 lifecycle events available per collection</div>
        <div class="grid md:grid-cols-3 gap-3 mt-4 text-sm">
          <div v-for="h in hooks" :key="h.event" class="p-3 rounded-xl bg-accent border border-border">
            <div class="font-semibold text-primary flex items-center gap-2">
              <Code2Icon :size="14" />
              {{ h.event }}
            </div>
            <div class="text-foreground text-xs mt-1">{{ h.desc }}</div>
            <div class="rounded-md border border-border bg-muted p-2 mt-2 overflow-auto">
              <pre class="text-xs text-foreground font-mono whitespace-pre-wrap">{{ h.code }}</pre>
            </div>
          </div>
        </div>
      </CardContent>
    </UiCard>

    <UiCard>
      <CardContent class="p-4">
        <div class="text-sm text-foreground flex items-center gap-2 mb-3">
          Hooks loaded from API for <code>{{ db }}/{{ col }}</code>:
        </div>
        <div class="rounded-md border border-border bg-muted p-2 overflow-auto">
          <pre class="text-xs text-foreground font-mono whitespace-pre-wrap">{{ out }}</pre>
        </div>
      </CardContent>
    </UiCard>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import axios from 'axios'
import { Anchor as AnchorIcon, Code2 as Code2Icon, RefreshCw as RefreshCwIcon } from '@lucide/vue'
import { UiPageHeader, UiCard, UiBadge, UiButton, UiInput } from '@/Components/UI'
import { CardContent } from '@/components/ui/card'

const db = ref('app')
const col = ref('users')
const out = ref('[]')
const hooks = [
  { event: 'beforeInsert', desc: 'Mutate document before insert', code: "$c->on('beforeInsert', fn($doc)=>[...])" },
  { event: 'afterInsert', desc: 'Logging / notification', code: 'afterInsert($doc,$id)' },
  { event: 'beforeUpdate', desc: 'Add updated_at timestamp', code: "return ['criteria'=>$c,'data'=>$d]" },
  { event: 'afterUpdate', desc: 'Audit trail', code: 'afterUpdate(...)' },
  { event: 'beforeRemove', desc: 'Prevent deletion of protected records', code: 'return false = cancel' },
  { event: 'afterRemove', desc: 'Cleanup', code: 'afterRemove($doc)' },
]

async function load() {
  const r = await axios.get(`/databases/${db.value}/collections/${col.value}/hooks`)
  out.value = JSON.stringify(r.data, null, 2)
}
</script>
