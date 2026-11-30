<template>
  <div class="space-y-5">
    <UiPageHeader
      title="Settings"
      description="Konfigurasi database dan koleksi – ID mode, encryption, dan opsi lainnya"
      :icon="SettingsIcon"
    >
      <template #actions>
        <UiButton size="sm" @click="load" variant="ghost">
          <RefreshCw :size="14"/> Reload
        </UiButton>
      </template>
    </UiPageHeader>

    <UiCard :padding="false">
      <div class="p-4 border-b border-border flex items-center justify-between">
        <div class="flex items-center gap-2">
          <div class="w-8 h-8 rounded-lg bg-primary/10 border border-primary grid place-items-center">
            <SettingsIcon class="w-4 h-4 text-primary" />
          </div>
          <div>
            <div class="text-sm font-medium text-foreground">Database / Collection</div>
            <div class="text-xs text-muted-foreground">ID mode dan konfigurasi koleksi</div>
          </div>
        </div>
        <div class="flex items-end gap-2">
          <div class="relative w-52">
            <DatabaseIcon class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
            <UiInput
              v-model="db"
              placeholder="app"
              class="pl-10 w-full"
            />
          </div>
          <div class="relative w-56">
            <FolderOpenIcon class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
            <UiInput
              v-model="col"
              placeholder="collection"
              class="pl-10 w-full"
            />
          </div>
          <UiButton @click="load">
            <RefreshCwIcon :size="14" />
            Load Config
          </UiButton>
          <UiButton @click="save">
            <SaveIcon :size="14" />
            Save
          </UiButton>
        </div>
      </div>

      <div class="p-4 grid md:grid-cols-2 gap-4">
        <UiCard>
          <CardHeader>
            <CardTitle class="text-base font-semibold">ID Mode</CardTitle>
          </CardHeader>
          <CardContent class="space-y-3 pt-0">
            <UiSelect
              v-model="idMode"
              label="Mode"
              :options="idModes"
            />
            <UiInput
              v-if="idMode === 'prefix'"
              v-model="prefix"
              label="Prefix"
              placeholder="USR"
            />
            <UiButton @click="applyId" class="w-full">
              <SaveIcon :size="14" />
              Apply ID Mode
            </UiButton>
            <p class="text-xs text-muted-foreground">Configuration is persisted via saveConfiguration()</p>
          </CardContent>
        </UiCard>

        <UiCard>
          <CardHeader>
            <CardTitle class="text-base font-semibold">Current Configuration</CardTitle>
          </CardHeader>
          <CardContent class="pt-0">
            <div class="rounded-md border border-border bg-muted p-3 overflow-auto max-h-[320px]">
              <pre class="text-xs text-primary font-mono whitespace-pre-wrap">{{ JSON.stringify(cfg, null, 2) }}</pre>
            </div>
          </CardContent>
        </UiCard>
      </div>
    </UiCard>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import axios from 'axios'
import { Settings as SettingsIcon, Database as DatabaseIcon, FolderOpen as FolderOpenIcon, RefreshCw as RefreshCwIcon, Save as SaveIcon } from '@lucide/vue'
import { UiPageHeader, UiCard, UiBadge, UiButton, UiInput, UiSelect } from '@/Components/UI'
import { CardHeader, CardTitle, CardContent } from '@/components/ui/card'

const db = ref('app')
const col = ref('users')
const cfg = ref({})
const idMode = ref('auto')
const prefix = ref('USR')

const idModes = [
  { value: 'auto', label: 'auto (UUID)' },
  { value: 'manual', label: 'manual' },
  { value: 'prefix', label: 'prefix' },
]

async function load() {
  const r = await axios.get(`/databases/${db.value}/collections/${col.value}/config`)
  cfg.value = r.data
}
async function save() {
  await axios.post(`/databases/${db.value}/collections/${col.value}/config/save`)
  await load()
}
async function applyId() {
  await axios.post(`/databases/${db.value}/collections/${col.value}/id-mode`, { mode: idMode.value, prefix: prefix.value })
  await load()
}
</script>
