<template>
  <div class="space-y-5">
    <!-- Header -->
    <UiPageHeader
      :title="db"
      :description="`${db}.bangron`"
      :icon="DatabaseIcon"
    >
      <template #actions>
        <div class="flex items-center gap-2">
          <UiButton @click="openCreateModal">
            <PlusIcon :size="14" />
            <span class="hidden sm:inline">New Collection</span>
          </UiButton>
          <UiButton variant="ghost" @click="load">
            <RefreshCwIcon class="w-4 h-4" :class="{ 'animate-spin': loading }" />
          </UiButton>
        </div>
      </template>
    </UiPageHeader>

    <!-- KPI Row -->
    <div v-if="collections.length" class="grid grid-cols-2 sm:grid-cols-3 gap-3">
      <UiCard class="bg-muted shadow-sm">
        <CardContent class="p-3">
          <div class="text-xs text-foreground mb-1">Collections</div>
          <div class="text-xl font-bold text-foreground">{{ collections.length }}</div>
        </CardContent>
      </UiCard>
      <UiCard class="bg-muted shadow-sm">
        <CardContent class="p-3">
          <div class="text-xs text-foreground mb-1">Total Documents</div>
          <div class="text-xl font-bold text-foreground">{{ totalDocs }}</div>
        </CardContent>
      </UiCard>
      <UiCard class="bg-muted shadow-sm hidden sm:block">
        <CardContent class="p-3">
          <div class="text-xs text-foreground mb-1">Engine</div>
          <div class="text-xl font-bold text-foreground">SQLite</div>
        </CardContent>
      </UiCard>
    </div>

    <!-- Collection Grid -->
    <div v-if="collections.length" class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
      <div
        v-for="col in collections"
        :key="col.name"
        class="hover:shadow-xl transition-shadow group"
        :class="{ 'border-destructive': deleteTarget === col.name }"
      >
        <!-- Delete confirmation -->
        <div v-if="deleteTarget === col.name" class="p-4 rounded-xl border border-destructive bg-destructive/5">
          <div class="flex items-start gap-3 mb-4">
            <div class="w-9 h-9 rounded-xl bg-destructive border border-destructive grid place-items-center flex-shrink-0 mt-0.5">
              <AlertCircleIcon class="w-5 h-5 text-destructive" />
            </div>
            <div>
              <div class="font-semibold text-foreground text-sm">Delete "{{ col.name }}"?</div>
              <div class="text-xs text-foreground mt-1">All documents and schema will be permanently deleted.</div>
            </div>
          </div>
          <div class="flex gap-2 justify-end">
            <UiButton variant="ghost" size="sm" @click="deleteTarget = null">Cancel</UiButton>
            <UiButton variant="destructive" size="sm" @click="confirmDelete(col.name)">Delete</UiButton>
          </div>
        </div>

        <!-- Card content -->
        <template v-else>
          <div class="p-4 rounded-xl border border-border bg-card flex flex-col group-hover:shadow-md transition-shadow">
            <div class="flex items-start justify-between mb-4">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-secondary border border-secondary grid place-items-center">
                  <FolderOpenIcon class="w-5 h-5 text-secondary" />
                </div>
                <div>
                  <div class="font-bold text-foreground">{{ col.name }}</div>
                  <div class="text-xs text-foreground font-mono">{{ db }}.{{ col.name }}</div>
                </div>
              </div>
              <UiButton
                variant="ghost"
                size="sm"
                class="opacity-0 group-hover:opacity-100 !text-destructive !border-destructive/40 hover:!bg-destructive/20 transition-opacity px-2"
                @click="deleteTarget = col.name"
              >
                <Trash2Icon class="w-3.5 h-3.5" />
              </UiButton>
            </div>
            <div class="flex flex-wrap gap-2 mb-4">
              <UiBadge>
                <HashIcon class="w-3 h-3 mr-1 text-foreground" />
                {{ col.docCount ?? 0 }} docs
              </UiBadge>
              <UiBadge>
                <LayersIcon class="w-3 h-3 mr-1 text-foreground" />
                {{ col.fieldCount ?? 0 }} fields
              </UiBadge>
            </div>
            <a :href="`/databases/${db}/collections/${col.name}`" class="UiButton btn-ghost btn-sm w-full text-center flex items-center justify-center gap-1.5">
              <ExternalLinkIcon class="w-3.5 h-3.5" />
              Open Documents
            </a>
          </div>
        </template>
      </div>
    </div>

    <!-- Empty State -->
    <div v-if="!collections.length && !loading" class="p-8 text-center">
      <div class="w-16 h-16 rounded-2xl bg-primary border border-primary grid place-items-center mb-5 mx-auto">
        <FolderPlusIcon class="w-8 h-8 text-primary" />
      </div>
      <div class="font-semibold text-foreground text-lg mb-1">No collections yet</div>
      <div class="text-sm text-foreground mb-5">Create your first collection in <span class="text-foreground font-mono">{{ db }}</span></div>
      <UiButton @click="openCreateModal">
        <PlusIcon class="w-4 h-4" />
        Create Collection
      </UiButton>
    </div>

    <!-- Create Collection Modal -->
    <div
      v-if="showCreateModal"
      class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center p-4 z-50" @click.self="showCreateModal = false"
    >
      <div class="rounded-xl border border-border bg-card shadow-2xl w-full max-w-md my-8">
        <div class="flex items-center justify-between p-6 border-b border-border">
          <div>
            <h3 class="font-bold text-lg text-foreground flex items-center gap-2">
              <FolderPlusIcon class="w-5 h-5 text-primary" />
              New Collection
            </h3>
          </div>
          <button class="btn-ghost btn-sm" @click="showCreateModal = false">
            <XIcon class="w-4 h-4" />
          </button>
        </div>
        <div class="p-6">
          <div class="mb-5">
            <div class="block text-xs font-medium text-foreground mb-1.5">Collection Name</div>
            <div class="relative">
              <FolderOpenIcon class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-muted-foreground" />
              <UiInput
                v-model="newColName"
                placeholder="e.g. posts, users"
                @keyup.enter="createCollection"
                ref="nameInput"
              />
            </div>
            <p v-if="createError" class="text-destructive text-xs mt-1.5 flex items-center gap-1">
              <AlertCircleIcon :size="12" />{{ createError }}
            </p>
          </div>
          <div class="flex justify-end gap-2 pt-2 border-t border-border">
            <button class="btn-ghost btn-sm" @click="showCreateModal = false">Cancel</button>
            <UiButton :disabled="!newColName.trim() || creating" @click="createCollection">
              <Loader2Icon v-if="creating" class="w-4 h-4 animate-spin" />
              <PlusIcon v-else class="w-4 h-4" />
              Create
            </UiButton>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, nextTick } from 'vue'
import axios from 'axios'
import { usePage } from '@inertiajs/vue3'
import { useToast } from '@/composables/useToast'
import {
  Database as DatabaseIcon, FolderOpen as FolderOpenIcon, FolderPlus as FolderPlusIcon, Plus as PlusIcon, ExternalLink as ExternalLinkIcon, Trash2 as Trash2Icon,
  RefreshCw as RefreshCwIcon, Hash as HashIcon, Layers as LayersIcon, X as XIcon, AlertCircle as AlertCircleIcon, Loader2 as Loader2Icon,
} from '@lucide/vue'
import { UiPageHeader, UiCard, UiBadge, UiButton, UiInput } from '@/Components/UI'
import { CardContent } from '@/components/ui/card'

const page = usePage()
const db = computed(() => page.props.db || '')
const api = axios.create({ baseURL: '' })
const toast = useToast()

const collections = ref([])
const loading = ref(false)
const deleteTarget = ref(null)
const showCreateModal = ref(false)
const newColName = ref('')
const creating = ref(false)
const createError = ref('')
const nameInput = ref(null)

const totalDocs = computed(() => collections.value.reduce((s, c) => s + (c.docCount || 0), 0))

onMounted(load)

async function load() {
  if (!db.value) return
  loading.value = true
  try {
    const r = await api.get(`/databases/${db.value}/collections`)
    const names = r.data.data || []
    collections.value = await Promise.all(
      names.map(async (name) => {
        const meta = { name, docCount: 0, fieldCount: 0 }
        try {
          const dr = await api.get(`/databases/${db.value}/collections/${name}/documents`, { params: { limit: 1, skip: 0 } })
          meta.docCount = dr.data.total ?? 0
        } catch {}
        try {
          const sr = await api.get(`/databases/${db.value}/collections/${name}/schema`)
          meta.fieldCount = Object.keys(sr.data.schema || {}).length
        } catch {}
        return meta
      })
    )
  } catch { collections.value = [] }
  finally { loading.value = false }
}

function openCreateModal() {
  newColName.value = ''
  createError.value = ''
  showCreateModal.value = true
  nextTick(() => nameInput.value?.focus())
}

async function createCollection() {
  const name = newColName.value.trim()
  if (!name) { createError.value = 'Nama collection wajib diisi'; return }
  if (!/^[a-z0-9_]+$/.test(name)) { createError.value = 'Hanya huruf kecil, angka, dan underscore'; return }
  creating.value = true
  createError.value = ''
  try {
    await api.post(`/databases/${db.value}/collections`, { name })
    showCreateModal.value = false
    await load()
  } catch (e) {
    createError.value = e.response?.data?.message || 'Gagal membuat collection'
  } finally { creating.value = false }
}

async function confirmDelete(name) {
  try {
    await api.delete(`/databases/${db.value}/collections/${name}`)
    deleteTarget.value = null
    await load()
  } catch (e) {
    toast.error('Gagal menghapus: ' + (e.response?.data?.message || e.message))
  }
}
</script>
