<template>
  <div class="rounded-box border border-base-300 bg-base-200 overflow-hidden">
    <!-- ── Table Scroll Area ── -->
    <div class="overflow-x-auto" ref="scrollRef">
      <table class="table table-sm w-full" :style="{ minWidth: tableMinWidth }">
        <!-- ═══ Header ═══ -->
        <thead>
          <tr class="border-b border-base-300">
            <!-- Checkbox -->
            <th v-if="selectable" class="w-10 text-center">
              <div class="flex items-center gap-1 whitespace-nowrap">
                <label class="flex justify-center">
                  <input
                    type="checkbox"
                    class="checkbox checkbox-sm"
                    :checked="allSelected"
                    :indeterminate="someSelected && !allSelected"
                    @change="toggleAll"
                  />
                </label>
              </div>
            </th>
            <!-- Expand -->
            <th v-if="expandable" class="w-8">
              <div class="flex items-center gap-1 whitespace-nowrap"></div>
            </th>
            <!-- # -->
            <th class="w-10 text-xs tabular-nums text-base-content/50">
              <div class="flex items-center gap-1 whitespace-nowrap text-base-content/50">#</div>
            </th>
            <!-- Data columns -->
            <th
              v-for="col in visibleColumns"
              :key="col.field"
              class="dt-col"
              :class="{ 'cursor-pointer hover:bg-base-300/20': col.sortable }"
              :style="colWidthStyle(col)"
              @click="col.sortable && toggleSort(col.field)"
            >
              <div class="flex items-center gap-1 whitespace-nowrap" :title="col.label">
                <span class="font-medium truncate">{{ col.label }}</span>
                <span v-if="col.sortable" class="inline-flex">
                  <ChevronUp v-if="sortField === col.field && sortDir === 1" class="w-3.5 h-3.5 text-primary" />
                  <ChevronDown v-else-if="sortField === col.field && sortDir === -1" class="w-3.5 h-3.5 text-primary" />
                  <ChevronsUpDown v-else class="w-3 h-3 text-base-content/50" />
                </span>
                <span class="badge badge-ghost badge-xs uppercase ml-1">{{ shortType(col.type) }}</span>
              </div>
            </th>
            <!-- Actions -->
            <th class="w-20 text-right">
              <div class="flex items-center gap-1 whitespace-nowrap">Actions</div>
            </th>
          </tr>

          <!-- ═══ Filter Row ═══ -->
          <tr v-if="showFilterRow" class="bg-base-300/30">
            <td v-if="selectable" class="w-10 text-center">
              <div class="flex items-center justify-center">
                <Filter class="w-3 h-3 text-base-content/50" />
              </div>
            </td>
            <td v-if="expandable"></td>
            <td></td>
            <td
              v-for="col in visibleColumns"
              :key="'f-' + col.field"
              class="px-2 py-1"
            >
              <input
                v-if="col.filterable"
                v-model="localFilters[col.field]"
                @keyup.enter="$emit('apply-filters', localFilters)"
                :placeholder="col.label"
                class="input input-xs w-full"
              />
              <span v-else class="text-base-content/45 text-[10px]">--</span>
            </td>
            <td class="text-right px-2 py-1.5">
              <button class="text-[11px] text-primary hover:text-primary font-medium" @click="$emit('apply-filters', localFilters)">Apply</button>
              <button class="text-[11px] text-base-content/55 hover:text-base-content/70 ml-2" @click="clearFilters">Clear</button>
            </td>
          </tr>
        </thead>

        <!-- ═══ Body ═══ -->
        <tbody>
          <!-- Loading skeleton -->
          <template v-if="loading">
            <tr v-for="n in skeletonRows" :key="'sk-' + n" class="border-b border-base-300/40 hover:bg-base-300/20 animate-pulse">
              <td v-if="selectable" class="w-10 text-center">
                <div class="skeleton w-4 h-4 rounded"></div>
              </td>
              <td v-if="expandable" class="w-8"></td>
              <td><div class="skeleton w-6 h-4 rounded"></div></td>
              <td v-for="col in visibleColumns" :key="'skc-' + col.field + '-' + n">
                <div class="skeleton h-4 rounded" :style="{ width: skeletonWidth(n, col.field) }"></div>
              </td>
              <td><div class="skeleton w-16 h-4 rounded"></div></td>
            </tr>
          </template>

          <!-- Data rows -->
          <template v-else>
            <tr
              v-for="(row, rowIdx) in data"
              :key="row._id"
              class="border-b border-base-300/40 hover:bg-base-300/20"
              :class="{ 'bg-primary/10': isSelected(row._id), 'bg-base-300/20': expandedId === row._id, 'bg-base-300/30': editingCell?.id === row._id, }"
            >
              <!-- Checkbox -->
              <td v-if="selectable" class="w-10 text-center">
                <label class="flex justify-center">
                  <input
                    type="checkbox"
                    class="checkbox checkbox-sm"
                    :checked="isSelected(row._id)"
                    @change="toggleSelect(row._id)"
                  />
                </label>
              </td>
              <!-- Expand -->
              <td v-if="expandable" class="w-8">
                <button
                  class="btn btn-ghost btn-xs btn-square"
                  :class="{ 'btn-active': expandedId === row._id }"
                  @click="toggleExpand(row._id)"
                >
                  <ChevronRight class="w-3.5 h-3.5 transition-transform duration-200"
                    :style="{ transform: expandedId === row._id ? 'rotate(90deg)' : '' }" />
                </button>
              </td>
              <!-- Row number -->
              <td class="w-10 text-xs tabular-nums text-base-content/50 text-base-content/50 text-xs tabular-nums">
                {{ offset + rowIdx + 1 }}
              </td>
              <!-- Data cells -->
              <td
                v-for="col in visibleColumns"
                :key="col.field"
                class="px-3 py-2 align-top"
                :class="cellClass(col, row)"
                @dblclick="startEdit(row, col)"
                tabindex="0"
                @keydown="onCellKeydown($event, row, col)"
              >
                <!-- Editing mode -->
                <template v-if="editingCell?.id === row._id && editingCell?.field === col.field">
                  <div class="flex flex-col gap-1" @click.stop>
                    <select
                      v-if="col.type === 'enum'"
                      v-model="editingCell.value"
                      class="input input-xs w-full"
                      @blur="saveEdit(row, col)"
                      @keyup.escape="cancelEdit"
                    >
                      <option value="">--</option>
                      <option v-for="opt in (col.enumOptions || [])" :key="opt" :value="opt">{{ opt }}</option>
                    </select>
                    <select
                      v-else-if="col.type === 'bool' || col.type === 'boolean'"
                      v-model="editingCell.value"
                      class="input input-xs w-full"
                      @blur="saveEdit(row, col)"
                      @keyup.escape="cancelEdit"
                    >
                      <option :value="true">true</option>
                      <option :value="false">false</option>
                    </select>
                    <input
                      v-else-if="isNumberType(col.type)"
                      v-model.number="editingCell.value"
                      type="number"
                      class="input input-xs w-full"
                      @blur="saveEdit(row, col)"
                      @keyup.enter="saveEdit(row, col)"
                      @keyup.escape="cancelEdit"
                      ref="editInputRef"
                    />
                    <input
                      v-else
                      v-model="editingCell.value"
                      type="text"
                      class="input input-xs w-full"
                      @blur="saveEdit(row, col)"
                      @keyup.enter="saveEdit(row, col)"
                      @keyup.escape="cancelEdit"
                      ref="editInputRef"
                    />
                  </div>
                </template>
                <!-- Display mode -->
                <template v-else>
                  <!-- Relation -->
                  <template v-if="col.relation">
                    <div class="flex flex-col">
                      <span class="text-sm">
                        {{ getRelationDisplay(col, row[col.field]) || '--' }}
                      </span>
                      <span class="font-mono text-[10px] text-base-content/50">{{ truncate(String(row[col.field] ?? ''), 12) }}</span>
                    </div>
                  </template>
                  <!-- Enum badge -->
                  <template v-else-if="col.badge && row[col.field]">
                    <span :class="badgeClass(col, row[col.field])">{{ row[col.field] }}</span>
                  </template>
                  <!-- Tags -->
                  <template v-else-if="col.type === 'tags' && Array.isArray(row[col.field])">
                    <div class="flex flex-wrap gap-1">
                      <span
                        v-for="tag in row[col.field].slice(0, 3)"
                        :key="tag"
                        class="badge badge-sm badge-outline"
                      >{{ tag }}</span>
                      <span v-if="row[col.field].length > 3" class="badge badge-ghost badge-xs">
                        +{{ row[col.field].length - 3 }}
                      </span>
                    </div>
                  </template>
                  <!-- Boolean -->
                  <template v-else-if="col.type === 'bool' || col.type === 'boolean'">
                    <span class="inline-flex rounded-field bg-base-300/60 p-1" :class="row[col.field] ? 'text-success' : 'text-base-content/40'">
                      <component :is="row[col.field] ? Check : X" class="w-3.5 h-3.5" />
                    </span>
                  </template>
                  <!-- Array count -->
                  <template v-else-if="Array.isArray(row[col.field])">
                    <span class="text-base-content/70 text-xs font-mono">[{{ row[col.field].length }}]</span>
                  </template>
                  <!-- Object indicator -->
                  <template v-else-if="isObjectValue(row[col.field])">
                    <span class="text-base-content/55 text-xs font-mono">{...}</span>
                  </template>
                  <!-- Date/DateTime -->
                  <template v-else-if="col.type === 'date' || col.type === 'datetime' || col.type === 'time'">
                    <span class="text-xs tabular-nums text-base-content/70" :title="String(row[col.field] ?? '')">
                      {{ formatDate(row[col.field]) }}
                    </span>
                  </template>
                  <!-- URL -->
                  <template v-else-if="col.type === 'url' && row[col.field]">
                    <a :href="row[col.field]" target="_blank" rel="noopener" class="link link-primary text-xs" @click.stop>
                      <ExternalLink class="w-3 h-3 inline mr-1" />
                      {{ truncate(String(row[col.field]), 30) }}
                    </a>
                  </template>
                  <!-- Default string/number -->
                  <template v-else>
                    <span class="block max-w-xs truncate text-sm" :title="String(row[col.field] ?? '')">
                      {{ formatCell(row[col.field], col) }}
                    </span>
                  </template>
                  <!-- Edit hint on hover -->
                  <span v-if="col.sortable && !col.readonly && !col.relation" class="hidden group-hover:inline-flex text-base-content/40">
                    <Pencil class="w-2.5 h-2.5" />
                  </span>
                </template>
              </td>
              <!-- Actions -->
              <td class="w-20 text-right">
                <div class="flex justify-end gap-1">
                  <button class="btn btn-ghost btn-xs btn-square" title="Edit" @click="$emit('edit', row)">
                    <Pencil class="w-3.5 h-3.5" />
                  </button>
                  <button class="btn btn-ghost btn-xs btn-square btn btn-error btn-xs btn-square" title="Delete" @click="$emit('delete', row)">
                    <Trash2 class="w-3.5 h-3.5" />
                  </button>
                </div>
              </td>
            </tr>

            <!-- Expanded row detail -->
            <tr v-if="expandable && expandedId && !data.find(r => r._id === expandedId)" :key="'exp-empty'">
              <td :colspan="totalCols"></td>
            </tr>
            <tr
              v-if="expandable && expandedId === row._id"
              v-for="row in data.filter(r => r._id === expandedId)"
              :key="'exp-' + row._id"
              class="bg-base-300/20"
            >
              <td :colspan="totalCols" class="p-0">
                <div class="p-4">
                  <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                      <FileJson class="w-4 h-4 text-base-content/55" />
                      <span class="text-xs font-medium text-base-content/70">Document {{ row._id }}</span>
                    </div>
                    <button class="btn btn-ghost btn-sm text-[11px]" @click="copyJson(row)">
                      <ClipboardCopy class="w-3 h-3 mr-1" /> Copy JSON
                    </button>
                  </div>
                  <pre class="mockup-code text-xs max-h-64 overflow-auto rounded-box">{{ formatJson(row) }}</pre>
                </div>
              </td>
            </tr>

            <!-- Empty state -->
            <tr v-if="!data.length && !loading">
              <td :colspan="totalCols" class="text-center py-12">
                <div class="flex flex-col items-center">
                  <component :is="emptyIcon" class="w-10 h-10 text-base-content/50 mb-3" />
                  <div class="text-base-content/70 font-medium mb-1">{{ emptyTitle }}</div>
                  <div class="text-base-content/50 text-xs">{{ emptySubtitle }}</div>
                </div>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <!-- ═══ Pagination Footer ═══ -->
    <div v-if="!loading" class="flex flex-wrap items-center justify-between gap-3 border-t border-base-300 p-3">
      <div class="flex items-center gap-3">
        <!-- Selection info -->
        <div v-if="selectable && selectedIds.size" class="flex items-center gap-2">
          <span class="text-xs text-primary font-medium">{{ selectedIds.size }} selected</span>
          <slot name="bulk-actions" :ids="[...selectedIds]" :clear="clearSelection" />
        </div>
        <div v-else class="text-xs text-base-content/55">
          <template v-if="total > 0">
            <span class="text-base-content/70 font-medium">{{ total }}</span> records
          </template>
        </div>
      </div>

      <div class="flex items-center gap-2">
        <!-- Page size -->
        <select
          :value="pageSize"
          @change="$emit('update:pageSize', Number($event.target.value))"
          class="select select-sm w-20"
        >
          <option :value="10">10</option>
          <option :value="25">25</option>
          <option :value="50">50</option>
          <option :value="100">100</option>
        </select>

        <!-- Page navigation -->
        <div class="join">
          <button
            class="join-item btn btn-sm btn-square"
            :disabled="currentPage <= 1"
            @click="$emit('go-to-page', currentPage - 1)"
          >
            <ChevronLeft class="w-4 h-4" />
          </button>

          <template v-for="p in pageNumbers" :key="p">
            <span v-if="p === '...'" class="px-2 text-base-content/50">...</span>
            <button
              v-else
              class="join-item btn btn-sm btn-square btn-sm"
              :class="{ 'btn-active btn-primary': p === currentPage }"
              @click="$emit('go-to-page', p)"
            >
              {{ p }}
            </button>
          </template>

          <button
            class="join-item btn btn-sm btn-square"
            :disabled="currentPage >= totalPages"
            @click="$emit('go-to-page', currentPage + 1)"
          >
            <ChevronRight class="w-4 h-4" />
          </button>
        </div>

        <!-- Jump to page -->
        <div class="hidden sm:flex items-center gap-1.5 text-xs text-base-content/55">
          <span>Go to</span>
          <input
            type="number"
            :value="currentPage"
            @keyup.enter="$emit('go-to-page', Math.max(1, Math.min(Number($event.target.value), totalPages)))"
            class="input input-xs w-14"
            :min="1"
            :max="totalPages"
          />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, reactive, nextTick, watch } from 'vue'
import {
  ChevronUp, ChevronDown, ChevronsUpDown, ChevronLeft, ChevronRight, ChevronRight as ChevronRightIcon,
  Pencil, Trash2, Check, X, Filter, FileJson, ClipboardCopy, ExternalLink,
  Inbox, Search,
} from '@lucide/vue'

const props = defineProps({
  columns: { type: Array, default: () => [] },
  data: { type: Array, default: () => [] },
  total: { type: Number, default: 0 },
  loading: { type: Boolean, default: false },
  selectable: { type: Boolean, default: true },
  expandable: { type: Boolean, default: true },
  showFilterRow: { type: Boolean, default: false },
  sortField: { type: String, default: '' },
  sortDir: { type: Number, default: -1 },
  pageSize: { type: Number, default: 25 },
  currentPage: { type: Number, default: 1 },
  offset: { type: Number, default: 0 },
  emptyTitle: { type: String, default: 'No records found' },
  emptySubtitle: { type: String, default: 'Try adjusting your filters or create a new record' },
  emptyIcon: { type: Object, default: () => Inbox },
  relationCache: { type: Object, default: () => ({}) },
})

const emit = defineEmits([
  'sort', 'apply-filters', 'clear-filters', 'edit', 'delete',
  'cell-edit', 'toggle-expand',
  'go-to-page', 'update:pageSize',
  'select', 'select-all',
])

// ── Visible columns ──
const visibleColumns = computed(() => props.columns.filter(c => !c.hidden))
const totalCols = computed(() => {
  let n = visibleColumns.value.length + 1 + 1 // # + actions
  if (props.selectable) n++
  if (props.expandable) n++
  return n
})
const tableMinWidth = computed(() => Math.max(700, visibleColumns.value.length * 160 + 200) + 'px')

// ── Selection ──
const selectedIds = ref(new Set())
const allSelected = computed(() => props.data.length > 0 && props.data.every(r => selectedIds.value.has(r._id)))
const someSelected = computed(() => props.data.some(r => selectedIds.value.has(r._id)) && !allSelected.value)

function isSelected(id) { return selectedIds.value.has(id) }
function toggleSelect(id) {
  const s = new Set(selectedIds.value)
  if (s.has(id)) s.delete(id); else s.add(id)
  selectedIds.value = s
  emit('select', [...s])
}
function toggleAll() {
  if (allSelected.value) {
    selectedIds.value = new Set()
  } else {
    selectedIds.value = new Set(props.data.map(r => r._id))
  }
  emit('select', [...selectedIds.value])
  emit('select-all', [...selectedIds.value])
}
function clearSelection() { selectedIds.value = new Set() }

// ── Expand ──
const expandedId = ref(null)
function toggleExpand(id) {
  expandedId.value = expandedId.value === id ? null : id
  emit('toggle-expand', expandedId.value)
}

// ── Sort ──
function toggleSort(field) {
  let dir
  if (props.sortField === field) {
    dir = props.sortDir === 1 ? -1 : 1
  } else {
    dir = 1
  }
  emit('sort', { field, dir })
}

// ── Filters ──
const localFilters = reactive({})
function clearFilters() {
  Object.keys(localFilters).forEach(k => delete localFilters[k])
  emit('clear-filters')
}

// ── Inline Editing ──
const editingCell = ref(null)

function startEdit(row, col) {
  if (col.readonly || col.relation) return
  if (col.type === 'array' || col.type === 'object' || col.type === 'json') return
  editingCell.value = {
    id: row._id,
    field: col.field,
    value: row[col.field],
    type: col.type,
  }
  nextTick(() => {
    const inputs = document.querySelectorAll('.input input-xs w-full')
    if (inputs.length) inputs[inputs.length - 1].focus()
  })
}

async function saveEdit(row, col) {
  if (!editingCell.value) return
  const { id, field, value } = editingCell.value
  editingCell.value = null
  if (row[field] === value) return
  emit('cell-edit', { id, field, value, row })
}

function cancelEdit() {
  editingCell.value = null
}

function onCellKeydown(e, row, col) {
  if (e.key === 'Enter' && !editingCell.value) {
    e.preventDefault()
    startEdit(row, col)
  }
}

watch(() => props.data, () => {
  editingCell.value = null
})

// ── Pagination ──
const totalPages = computed(() => Math.max(1, Math.ceil(props.total / props.pageSize)))

const pageNumbers = computed(() => {
  const pages = []
  const total = totalPages.value
  const curr = props.currentPage
  if (total <= 7) {
    for (let i = 1; i <= total; i++) pages.push(i)
  } else {
    pages.push(1)
    if (curr > 3) pages.push('...')
    for (let i = Math.max(2, curr - 1); i <= Math.min(total - 1, curr + 1); i++) {
      pages.push(i)
    }
    if (curr < total - 2) pages.push('...')
    pages.push(total)
  }
  return pages
})

// ── Helpers ──
function shortType(t) {
  const map = {
    string: 'str', text: 'txt', email: 'mail', password: 'pwd', url: 'url', slug: 'slug',
    int: 'int', integer: 'int', float: 'flt', double: 'flt', number: 'num', decimal: 'dec',
    bool: 'bool', boolean: 'bool',
    array: 'arr', object: 'obj', json: 'json',
    enum: 'enum', tags: 'tags',
    date: 'date', datetime: 'dt', time: 'time',
    relation: 'rel',
  }
  return map[t] || t?.slice(0, 4) || ''
}

function isNumberType(t) {
  return ['int', 'integer', 'float', 'double', 'number', 'decimal'].includes(t)
}

function isObjectValue(v) {
  return v !== null && typeof v === 'object' && !Array.isArray(v)
}

function truncate(s, len) {
  if (!s) return '--'
  return s.length > len ? s.slice(0, len - 1) + '\u2026' : s
}

function formatCell(v, col) {
  if (v === null || v === undefined) return '--'
  if (typeof v === 'boolean') return v ? 'true' : 'false'
  const s = String(v)
  return s.length > 80 ? s.slice(0, 77) + '\u2026' : s
}

function formatDate(v) {
  if (!v) return '--'
  try {
    const d = new Date(v)
    if (isNaN(d.getTime())) return String(v)
    const now = new Date()
    const isToday = d.toDateString() === now.toDateString()
    if (isToday) {
      return d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' })
    }
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: d.getFullYear() !== now.getFullYear() ? 'numeric' : undefined })
  } catch {
    return String(v)
  }
}

function getRelationDisplay(col, id) {
  if (!id || !col.relation) return null
  const key = `${col.relation.db}.${col.relation.collection}`
  return props.relationCache?.[key]?.[id] || null
}

function badgeClass(col, value) {
  const color = col.colorMap?.[value] || 'slate'
  const map = {
    gray: 'bg-slate-700/80 text-base-content',
    blue: 'bg-blue-900/80 text-blue-200',
    green: 'bg-emerald-900/80 text-emerald-200',
    amber: 'bg-amber-900/80 text-amber-200',
    red: 'bg-error/10 text-red-200',
    violet: 'bg-violet-900/80 text-secondary',
    slate: 'bg-base-300/30/80 text-base-content',
  }
  return 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium ' + (map[color] || map.slate)
}

function cellClass(col, row) {
  return {
    'cursor-pointer': col.sortable && !col.readonly && !col.relation,
    'dt-cell-bool': col.type === 'bool' || col.type === 'boolean',
    'dt-cell-relation': col.relation,
    'dt-cell-enum': col.badge,
  }
}

function colWidthStyle(col) {
  if (col.type === 'bool' || col.type === 'boolean') return { width: '80px', minWidth: '80px' }
  if (col.type === 'tags') return { width: '180px', minWidth: '140px' }
  return {}
}

function formatJson(obj) {
  return JSON.stringify(obj, null, 2)
}

function copyJson(row) {
  navigator.clipboard.writeText(JSON.stringify(row, null, 2)).catch(() => {})
}

function skeletonWidth(n, field) {
  const widths = ['40%', '60%', '80%', '55%', '70%', '45%', '65%', '50%']
  return widths[(n + field.length) % widths.length]
}
const skeletonRows = 8

defineExpose({ clearSelection, selectedIds })
</script>