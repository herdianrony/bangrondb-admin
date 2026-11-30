<template>
  <div class="space-y-5">
    <UiPageHeader
      title="Permissions Registry"
      description="Kelola daftar aksi / permission secara dinamis – auth.permissions"
      :icon="KeyRoundIcon"
    >
      <template #actions>
        <UiButton size="sm" @click="load" :loading="loading" variant="ghost">
          <RefreshCw :size="14"/> Reload
        </UiButton>
      </template>
    </UiPageHeader>

    <div class="grid lg:grid-cols-3 gap-4">
      <UiCard class="lg:col-span-2" :padding="false">
        <div class="p-4 border-b border-border flex items-center justify-between">
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-accent grid place-items-center">
              <KeyRoundIcon class="w-4 h-4 text-success" />
            </div>
            <div class="text-sm font-medium text-foreground">Permissions ({{ list.length }})</div>
          </div>
          <div class="text-xs text-muted-foreground">Kelola daftar aksi / permission secara dinamis</div>
        </div>

        <div class="p-4">
          <div v-for="(items, grp) in grouped" :key="grp" class="mb-4">
            <div class="text-xs uppercase text-muted-foreground mb-2">{{ grp }}</div>
            <div class="grid sm:grid-cols-2 gap-2">
              <div v-for="p in items" :key="p.name" class="rounded-xl border border-border bg-card p-3 flex flex-col gap-1">
                <div class="font-mono text-primary text-sm">{{ p.name }}</div>
                <div class="text-xs text-foreground">{{ p.label }}</div>
                <div class="text-xs text-muted-foreground">{{ p.description || '—' }}</div>
                <button v-if="!p.is_system" @click="remove(p)" class="mt-1 text-xs text-destructive hover:underline">
                  Delete
                </button>
              </div>
            </div>
          </div>
          <div v-if="!list.length" class="text-center py-8 text-sm text-muted-foreground">
            No permissions found
          </div>
        </div>
      </UiCard>

      <UiCard>
        <CardHeader>
          <CardTitle class="text-base font-semibold">New Permission</CardTitle>
        </CardHeader>
        <CardContent class="space-y-3">
          <UiInput v-model="form.name" label="Permission key" placeholder="export_invoice" hint="a-z0-9_" />
          <UiInput v-model="form.label" label="Label" placeholder="Label" />
          <UiSelect
            v-model="form.group"
            label="Group"
            :options="groups"
          />
          <UiTextarea v-model="form.description" label="Description" :rows="2" placeholder="Description" />
          <UiButton @click="save" class="w-full">
            Create
          </UiButton>
        </CardContent>
        <CardFooter v-if="msg" class="pt-4">
          <div class="text-xs" :class="msg.startsWith('Created') ? 'text-success' : 'text-destructive'">
            {{ msg }}
          </div>
        </CardFooter>
      </UiCard>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import axios from 'axios'
import { useToast } from '@/composables/useToast'
import { confirm as confirmDialog } from '@/composables/useConfirm'
import { KeyRound as KeyRoundIcon, RefreshCw } from '@lucide/vue'
import { UiPageHeader, UiCard, UiBadge, UiButton, UiInput, UiSelect, UiTextarea } from '@/Components/UI'
import { CardHeader, CardTitle, CardContent, CardFooter } from '@/components/ui/card'

const toast = useToast()
const list = ref([])
const grouped = ref({})
const msg = ref('')
const form = reactive({ name: '', label: '', group: 'custom', description: '' })
const loading = ref(false)
const groups = ['crud', 'admin', 'data', 'workflow', 'custom']

async function load() {
  loading.value = true
  try {
    const r = await axios.get('/admin/permissions').catch(() => ({ data: { data: [], grouped: {} } }))
    list.value = r.data.data || []
    grouped.value = r.data.grouped || {}
  } finally { loading.value = false }
}
async function save() {
  try {
    const r = await axios.post('/admin/permissions', form)
    msg.value = 'Created ✔'
    form.name = ''; form.label = ''; form.description = ''; form.group = 'custom'
    await load()
  } catch (e) {
    msg.value = e.response?.data?.message || e.message
    toast.error(msg.value)
  }
}
async function remove(p) {
  if (!confirm('Delete ' + p.name + '?')) return
  try {
    await axios.delete('/admin/permissions/' + encodeURIComponent(p.name))
    await load()
  } catch (e) {
    alert(e.response?.data?.message || e.message)
  }
}
onMounted(load)
</script>


