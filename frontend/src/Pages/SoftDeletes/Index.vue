<template>
  <div class="space-y-5">
    <UiPageHeader
      title="Soft Deletes"
      description="Manage soft delete configuration for collections"
      :icon="Trash2Icon"
    >
      <template #actions>
        <UiButton @click="toggle">
          <SaveIcon :size="14" />
          Apply
        </UiButton>
      </template>
    </UiPageHeader>

    <div class="grid md:grid-cols-4 gap-3 items-end">
      <UiInput v-model="db" placeholder="db" />
      <UiInput v-model="col" placeholder="collection" />
      <div class="flex items-center gap-2">
        <input type="checkbox" v-model="enabled" class="rounded" />
        <label class="text-xs text-foreground">useSoftDeletes</label>
      </div>
    </div>

    <div class="grid md:grid-cols-2 gap-4">
      <UiCard>
        <CardHeader>
          <CardTitle class="text-base font-semibold flex items-center gap-2">
            <RotateCcwIcon :size="16" class="text-success" />
            Restore
          </CardTitle>
        </CardHeader>
        <CardContent class="pt-0 space-y-2">
          <UiTextarea v-model="filter" rows="4" class="font-mono text-sm" placeholder='{ "username": "johndoe" }' />
          <UiButton @click="restore" class="w-full">
            <RotateCcwIcon :size="16" />
            Restore
          </UiButton>
        </CardContent>
      </UiCard>

      <UiCard>
        <CardHeader class="flex items-center gap-2">
          <CardTitle class="text-base font-semibold text-destructive flex items-center gap-2">
            <AlertTriangleIcon :size="16" />
            Force Delete
          </CardTitle>
        </CardHeader>
        <CardContent class="pt-0 space-y-2">
          <UiTextarea v-model="filter2" rows="4" class="font-mono text-sm" placeholder='{ "status": "banned" }' />
          <UiButton variant="destructive" @click="forceDelete" class="w-full">
            <Trash2Icon :size="16" />
            Force Delete Permanent
          </UiButton>
        </CardContent>
      </UiCard>
    </div>

    <div class="rounded-md border border-border bg-muted p-3 overflow-auto">
      <pre class="text-xs text-foreground font-mono whitespace-pre-wrap">{{ out }}</pre>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import axios from 'axios'
import { Trash2 as Trash2Icon, RotateCcw as RotateCcwIcon, AlertTriangle as AlertTriangleIcon, Save as SaveIcon } from '@lucide/vue'
import { UiPageHeader, UiCard, UiBadge, UiButton, UiInput, UiTextarea } from '@/Components/UI'
import { CardHeader, CardTitle, CardContent } from '@/components/ui/card'

const db = ref('app')
const col = ref('users')
const enabled = ref(true)
const filter = ref('{ "username": "johndoe" }')
const filter2 = ref('{ "status": "banned" }')
const out = ref('')

async function toggle() {
  const r = await axios.post(`/databases/${db.value}/collections/${col.value}/soft-deletes`, { enabled: enabled.value })
  out.value = JSON.stringify(r.data, null, 2)
}
async function restore() {
  const r = await axios.post(`/databases/${db.value}/collections/${col.value}/restore`, { filter: JSON.parse(filter.value) })
  out.value = JSON.stringify(r.data, null, 2)
}
async function forceDelete() {
  const r = await axios.post(`/databases/${db.value}/collections/${col.value}/force-delete`, { filter: JSON.parse(filter2.value) })
  out.value = JSON.stringify(r.data, null, 2)
}
</script>
