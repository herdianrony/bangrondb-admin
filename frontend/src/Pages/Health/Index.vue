<template>
  <div class="space-y-5">
    <div class="flex items-center gap-3">
      <div class="w-9 h-9 rounded-lg bg-success border border-success grid place-items-center">
        <Heart class="w-4 h-4 text-success" />
      </div>
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-base-content">Health</h1>
        <p class="text-base-content/55 text-sm mt-0.5">Monitor database health and performance metrics</p>
      </div>
    </div>
    <div class="card flex gap-3 items-end flex-wrap">
      <input v-model="db" class="input w-56" placeholder="database name"/>
      <button class="btn flex items-center gap-2" @click="load"><Heart :size="16" /> Check Health</button>
      <button class="btn btn-ghost flex items-center gap-2" @click="vacuum"><HardDrive :size="16" /> Vacuum</button>
      <span class="badge" v-if="last">updated {{ last }}</span>
    </div>
    <div class="grid md:grid-cols-3 gap-4" v-if="health.metrics">
      <div class="stat bg-base-200 shadow-sm" v-for="(v,k) in health.metrics" :key="k">
        <div class="text-base-content/70 text-xs">{{ k }}</div>
        <div class="text-2xl font-bold">{{ typeof v === 'object' ? JSON.stringify(v) : v }}</div>
      </div>
    </div>
    <div class="grid lg:grid-cols-2 gap-4">
      <div class="card">
        <h3 class="font-semibold mb-2 flex items-center gap-2"><Heart :size="16" class="text-rose-400" /> Health Report</h3>
        <pre class="mockup-code text-xs overflow-auto rounded-box max-h-[380px]">{{ JSON.stringify(health.report, null, 2) }}</pre>
      </div>
      <div class="card">
        <h3 class="font-semibold mb-2 flex items-center gap-2"><RefreshCw :size="16" class="text-primary" /> Performance</h3>
        <pre class="mockup-code text-xs overflow-auto rounded-box max-h-[380px]">{{ JSON.stringify(metrics, null, 2) }}</pre>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref } from 'vue'
import axios from 'axios'
import { Heart, RefreshCw, HardDrive } from '@lucide/vue'
const db = ref('app')
const health = ref({})
const metrics = ref({})
const last = ref('')
async function load(){
  const h = await axios.get(`/databases/${db.value}/health`)
  health.value = h.data
  const m = await axios.get(`/databases/${db.value}/metrics`)
  metrics.value = m.data
  last.value = new Date().toLocaleTimeString()
}
async function vacuum(){ await axios.post(`/databases/${db.value}/vacuum`); load() }
</script>