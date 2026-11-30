<template>
  <div class="space-y-5">
    <section class="hero bg-base-200 rounded-box border border-base-300 py-6">
      <div class="hero-content w-full max-w-none px-6 flex-col lg:flex-row lg:justify-between gap-4">
        <div class="flex items-center gap-4">
          <div class="grid size-11 place-items-center rounded-box bg-primary text-primary-content"><Palette class="size-5" /></div>
          <div><h1 class="text-2xl font-bold">Themes</h1><p class="text-sm text-base-content/60">Aktifkan tema dan atur opsi tanpa mengubah kode</p></div>
        </div>
        <a href="/t/tentang" target="_blank" class="btn btn-ghost"><ExternalLink class="size-4" /> Lihat Situs</a>
      </div>
    </section>

    <div class="grid lg:grid-cols-[minmax(0,1fr)_320px] gap-4 items-start">
      <section class="grid sm:grid-cols-2 gap-3">
        <div v-for="t in themes" :key="t.slug" class="card card-border bg-base-200 shadow-sm" :class="t.active?'border-primary':''">
          <div class="card-body gap-3">
            <div class="flex items-center justify-between"><h2 class="card-title text-base">{{ t.label || t.name }}</h2><span v-if="t.active" class="badge badge-success badge-sm">aktif</span></div>
            <p class="text-xs text-base-content/60">{{ t.description }}</p>
            <div class="rounded-box border border-base-300 bg-base-100 p-4 text-xs">
              <div class="font-bold mb-1">Preview</div><div class="h-2 w-3/4 rounded bg-primary mb-2"></div><div class="h-2 w-1/2 rounded bg-base-300 mb-2"></div>
              <div class="flex gap-1"><span class="badge badge-primary badge-xs">Primary</span><span class="badge badge-success badge-xs">Success</span></div>
            </div>
            <div class="card-actions justify-end">
              <button v-if="!t.active" class="btn btn-primary btn-sm" @click="activate(t)">Aktifkan</button>
              <button class="btn btn-ghost btn-sm" @click="select(t)">Opsi</button>
              <a href="/t/tentang" target="_blank" class="btn btn-ghost btn-sm"><ExternalLink class="size-3.5" /></a>
            </div>
            <div class="text-[10px] font-mono text-base-content/50">{{ t.slug }} · v{{ t.version }}</div>
          </div>
        </div>
      </section>

      <aside v-if="current" class="card card-border bg-base-200 sticky top-20">
        <div class="card-body">
          <h2 class="card-title text-base">Opsi: {{ current.label }}</h2>
          <p class="text-[11px] text-base-content/60">Tersimpan di storage/config/theme.json</p>
          <fieldset v-for="(def,key) in (current.options||{})" :key="key" class="fieldset">
            <legend class="fieldset-legend">{{ def.label || key }}</legend>
            <input v-if="def.type==='color'" type="color" class="input w-full h-10 p-1" v-model="optionValues[key]" />
            <input v-else-if="def.type==='bool'" type="checkbox" class="toggle toggle-primary" v-model="optionValues[key]" />
            <input v-else class="input w-full" v-model="optionValues[key]" />
          </fieldset>
          <div class="card-actions"><button class="btn btn-primary btn-block btn-sm" @click="saveOptions">Simpan Opsi</button></div>
          <div class="divider text-xs">Template hierarchy</div>
          <code class="text-[10px] text-base-content/60">page-{slug} → page-{id} → page-{template} → page → index</code>
        </div>
      </aside>
      <aside v-else class="card card-border bg-base-200"><div class="card-body text-center text-base-content/60">Pilih tema untuk mengedit opsi.</div></aside>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { Palette, ExternalLink } from '@lucide/vue'
import { useToast } from '@/composables/useToast'

const toast = useToast()
const themes = ref([])
const current = ref(null)
const optionValues = ref({})
const busy = ref(false)

function select(t) {
  current.value = t
  optionValues.value = { ...(t.settings || {}) }
}

async function load() {
  try {
    const r = await axios.get('/themes')
    themes.value = r.data.themes || []
    const active = themes.value.find(t => t.active)
    if (active) select(active)
  } catch (e) { toast.error('Gagal memuat tema') }
}

async function activate(t) {
  try {
    await axios.post(`/themes/${t.slug}/activate`)
    toast.success(`Tema ${t.label} diaktifkan`)
    await load()
  } catch (e) { toast.error('Gagal mengaktifkan tema') }
}

async function saveOptions() {
  if (!current.value) return
  busy.value = true
  try {
    await axios.post(`/themes/${current.value.slug}/options`, optionValues.value)
    toast.success('Opsi tema disimpan')
    await load()
  } catch (e) { toast.error('Gagal menyimpan opsi') }
  finally { busy.value = false }
}

onMounted(load)
</script>
