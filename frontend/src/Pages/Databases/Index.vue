<template>
  <div class="space-y-5">
    <UiPageHeader
      title="Databases"
      description="Create, rename, and manage your databases"
      :icon="DatabaseIcon"
    >
      <template #badge>
        <UiBadge color="secondary">{{ list.length }}</UiBadge>
      </template>
      <template #actions>
        <UiButton size="sm" @click="load" :loading="loading" variant="ghost">
          <RefreshCw :size="14"/> Reload
        </UiButton>
      </template>
    </UiPageHeader>

    <UiCard :padding="false">
      <div class="p-4 border-b border-border flex items-center justify-between">
        <div class="flex items-center gap-2">
          <div class="w-8 h-8 rounded-lg bg-primary/10 border border-primary grid place-items-center">
            <DatabaseIcon class="w-4 h-4 text-primary" />
          </div>
          <div>
            <div class="text-sm font-medium text-foreground">Database Name</div>
            <div class="text-xs text-muted-foreground">Create, rename, drop databases</div>
          </div>
        </div>
        <div class="flex items-end gap-2">
          <div class="relative w-64">
            <DatabaseIcon class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
            <input
              v-model="name"
              class="input w-full pl-10"
              placeholder="app_v2"
              @keyup.enter="createDB"
            />
          </div>
          <UiButton @click="createDB">
            <Plus class="w-4 h-4" />
            Create DB
          </UiButton>
        </div>
      </div>

      <div class="p-4">
        <div v-if="list.length" class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
          <div v-for="db in list" :key="db" class="hover:shadow-xl transition-shadow">
            <div class="rounded-xl border border-border bg-card p-4 flex flex-col">
              <div class="flex justify-between items-start mb-4">
                <div class="flex items-center gap-3">
                  <div class="w-10 h-10 rounded-xl bg-primary border border-primary grid place-items-center">
                    <DatabaseIcon class="w-5 h-5 text-primary" />
                  </div>
                  <div>
                    <div class="font-semibold text-foreground">{{ db }}</div>
                    <div class="text-xs text-muted-foreground font-mono">{{ db }}.bangron</div>
                  </div>
                </div>
                <UiBadge color="secondary" size="sm">SQLite</UiBadge>
              </div>
              <div class="flex gap-2 mt-auto">
                <UiButton variant="ghost" size="sm" class="flex-1" @click="openDb(db)">
                  <ExternalLink class="w-3.5 h-3.5" />
                  Open
                </UiButton>
                <UiButton variant="ghost" size="sm" @click="renameDb(db)">
                  <Pencil class="w-3.5 h-3.5" />
                </UiButton>
                <UiButton variant="destructive" size="sm" @click="drop(db)">
                  <Trash2 class="w-3.5 h-3.5" />
                </UiButton>
              </div>
            </div>
          </div>
        </div>

        <div v-if="!list.length" class="p-8 text-center">
          <DatabaseIcon class="w-12 h-12 text-foreground mb-3 mx-auto" />
          <div class="font-medium text-foreground">No databases yet</div>
          <div class="text-sm text-muted-foreground mt-1">Create your first database above</div>
        </div>
      </div>
    </UiCard>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { confirm as confirmDialog, prompt as promptDialog } from '@/composables/useConfirm'
import { Database as DatabaseIcon, Plus, RefreshCw, ExternalLink, Pencil, Trash2 } from '@lucide/vue'
import { UiPageHeader, UiCard, UiBadge, UiButton } from '@/Components/UI'

const list = ref([])
const name = ref('')
const loading = ref(false)

async function load() {
  loading.value = true
  try {
    const r = await axios.get('/databases')
    list.value = r.data.data
  } finally { loading.value = false }
}
async function createDB() {
  if (!name.value) return
  await axios.post('/databases', { name: name.value })
  name.value = ''
  await load()
}
async function drop(db) {
  if (!(await confirmDialog({ title: 'Delete Database', message: 'Drop ' + db + '?', confirmText: 'Delete', danger: true }))) return
  await axios.delete('/databases/' + db)
  await load()
}
async function renameDb(old) {
  const nn = await promptDialog({ title: 'Rename Database', label: 'New name', default: old + '_v2' })
  if (!nn) return
  await axios.post(`/databases/${old}/rename`, { new_name: nn })
  await load()
}
function openDb(db) {
  location.href = '/databases/' + db + '/collections'
}
onMounted(load)
</script>
