<template>
  <div class="space-y-5">
    <UiPageHeader
      title="Query Builder"
      description="Run Mongo-style queries against any collection"
      :icon="DatabaseIcon"
    >
      <template #actions>
        <UiButton @click="run">
          <PlayIcon :size="14" />
          Run Query
        </UiButton>
      </template>
    </UiPageHeader>

    <UiCard :padding="false">
      <div class="p-4 border-b border-border grid md:grid-cols-3 gap-3">
        <div>
          <div class="block text-xs font-medium text-foreground mb-1.5">Database</div>
          <UiInput v-model="db" placeholder="app" />
        </div>
        <div>
          <div class="block text-xs font-medium text-foreground mb-1.5">Collection</div>
          <UiInput v-model="col" placeholder="users" />
        </div>
      </div>
    </UiCard>

    <div class="grid lg:grid-cols-2 gap-4">
      <UiCard>
        <CardHeader>
          <CardTitle class="text-base font-semibold flex items-center gap-2">
            <FilterIcon :size="14" class="text-foreground" />
            Filter (Mongo-style)
          </CardTitle>
        </CardHeader>
        <CardContent class="pt-0 space-y-3">
          <UiTextarea v-model="filter" rows="10" class="font-mono text-sm" placeholder='{ "age": { "$gte": 21 }, "status": "active" }' />
          <div class="flex flex-wrap gap-2 mt-2 text-xs">
            <button v-for="s in samples" :key="s.label" @click="filter=s.code" class="badge hover:bg-accent rounded-xl px-2 py-1 text-xs cursor-pointer">{{ s.label }}</button>
          </div>
        </CardContent>
      </UiCard>

      <UiCard>
        <CardHeader class="flex items-center gap-2">
          <CardTitle class="text-base font-semibold">Projection & Sort</CardTitle>
        </CardHeader>
        <CardContent class="pt-0 space-y-3">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <div class="block text-xs font-medium text-foreground mb-1.5">Projection</div>
              <UiInput v-model="projection" class="font-mono" placeholder='{"name":1}' />
            </div>
            <div>
              <div class="block text-xs font-medium text-foreground mb-1.5">Sort</div>
              <UiInput v-model="sort" class="font-mono" placeholder='{"_id":-1}' />
            </div>
          </div>
          <div class="block text-xs font-medium text-foreground mb-1.5">Results ({{ results.length }})</div>
          <div class="rounded-md border border-border bg-muted p-2 overflow-auto h-[260px]">
            <pre class="text-xs text-foreground font-mono whitespace-pre-wrap">{{ JSON.stringify(results, null, 2) }}</pre>
          </div>
        </CardContent>
      </UiCard>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import axios from 'axios'
import { Play as PlayIcon, Filter as FilterIcon, Database as DatabaseIcon } from '@lucide/vue'
import { UiPageHeader, UiCard, UiBadge, UiButton, UiInput, UiTextarea } from '@/Components/UI'
import { CardHeader, CardTitle, CardContent } from '@/components/ui/card'

const db = ref('app')
const col = ref('users')
const filter = ref('{\n  "age": { "$gte": 21 },\n  "status": "active"\n}')
const projection = ref('')
const sort = ref('{"_id":-1}')
const results = ref([])

const samples = [
  {label:'$gt', code:'{\n  "age": { "$gt": 18 }\n}'},
  {label:'$in', code:'{\n  "role": { "$in": ["admin","editor"] }\n}'},
  {label:'$or', code:'{\n  "$or": [\n    {"age":{"$lt":18}},\n    {"age":{"$gt":65}}\n  ]\n}'},
  {label:'$regex', code:'{\n  "name": { "$regex": "^John" }\n}'},
  {label:'$exists', code:'{\n  "email": { "$exists": true }\n}'},
  {label:'dot notation', code:'{\n  "address.city": "Jakarta"\n}'},
  {label:'$fuzzy', code:'{\n  "description": {\n    "$fuzzy": { "$search": "important", "$minScore": 0.7 }\n  }\n}'},
]

async function run(){
  try{
    const body = {
      filter: JSON.parse(filter.value||'{}'),
      projection: projection.value ? JSON.parse(projection.value) : null,
      sort: sort.value ? JSON.parse(sort.value) : {},
      limit: 50, skip: 0
    }
    const r = await axios.post(`/databases/${db.value}/collections/${col.value}/query`, body)
    results.value = r.data.data
  }catch(e){ results.value = [{error: e.message}] }
}
</script>
