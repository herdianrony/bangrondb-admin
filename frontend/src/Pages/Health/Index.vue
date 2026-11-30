<template>
  <div class="space-y-5">
    <UiPageHeader
      title="Health"
      description="Monitor database health and performance metrics"
      :icon="HeartIcon"
    >
      <template #actions>
        <div class="flex items-end gap-2">
          <UiInput v-model="db" placeholder="database name" class="w-56" />
          <UiButton @click="load">
            <HeartIcon :size="14" />
            Check Health
          </UiButton>
          <UiButton variant="ghost" @click="vacuum">
            <HardDriveIcon :size="14" />
            Vacuum
          </UiButton>
        </div>
      </template>
    </UiPageHeader>

    <div v-if="last" class="flex items-center gap-2 text-xs text-foreground">
      <span class="badge badge-secondary">updated {{ last }}</span>
    </div>

    <div v-if="health.metrics" class="grid md:grid-cols-3 gap-4">
      <UiCard v-for="(v, k) in health.metrics" :key="k" class="bg-muted shadow-sm">
        <CardContent class="p-4">
          <div class="text-xs text-foreground mb-1">{{ k }}</div>
          <div class="text-2xl font-bold">{{ typeof v === 'object' ? JSON.stringify(v) : v }}</div>
        </CardContent>
      </UiCard>
    </div>

    <div v-if="health.metrics" class="grid lg:grid-cols-2 gap-4">
      <UiCard>
        <CardHeader>
          <CardTitle class="text-base font-semibold flex items-center gap-2">
            <HeartIcon :size="16" class="text-rose-400" />
            Health Report
          </CardTitle>
        </CardHeader>
        <CardContent class="pt-0">
          <div class="rounded-md border border-border bg-muted p-3 overflow-auto max-h-[380px]">
            <pre class="text-xs text-foreground font-mono whitespace-pre-wrap">{{ JSON.stringify(health.report, null, 2) }}</pre>
          </div>
        </CardContent>
      </UiCard>

      <UiCard>
        <CardHeader>
          <CardTitle class="text-base font-semibold flex items-center gap-2">
            <RefreshCwIcon :size="16" class="text-primary" />
            Performance
          </CardTitle>
        </CardHeader>
        <CardContent class="pt-0">
          <div class="rounded-md border border-border bg-muted p-3 overflow-auto max-h-[380px]">
            <pre class="text-xs text-foreground font-mono whitespace-pre-wrap">{{ JSON.stringify(metrics, null, 2) }}</pre>
          </div>
        </CardContent>
      </UiCard>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import axios from 'axios'
import { Heart as HeartIcon, RefreshCw as RefreshCwIcon, HardDrive as HardDriveIcon } from '@lucide/vue'
import { UiPageHeader, UiCard, UiBadge, UiButton, UiInput } from '@/Components/UI'
import { CardHeader, CardTitle, CardContent } from '@/components/ui/card'

const db = ref('app')
const health = ref({})
const metrics = ref({})
const last = ref('')

async function load() {
  const h = await axios.get(`/databases/${db.value}/health`)
  health.value = h.data
  const m = await axios.get(`/databases/${db.value}/metrics`)
  metrics.value = m.data
  last.value = new Date().toLocaleTimeString()
}
async function vacuum() {
  await axios.post(`/databases/${db.value}/vacuum`)
  await load()
}
</script>
