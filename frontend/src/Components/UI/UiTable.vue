<template>
  <div class="overflow-x-auto rounded-box border border-base-300 bg-base-200">
    <table class="table table-zebra table-sm">
      <thead>
        <tr>
          <th v-for="col in columns" :key="col.key" class="whitespace-nowrap">{{ col.label }}</th>
          <th v-if="$slots.actions"></th>
        </tr>
      </thead>
      <tbody>
        <template v-if="loading">
          <tr v-for="i in 3" :key="'s'+i">
            <td :colspan="columns.length + ($slots.actions?1:0)">
              <div class="skeleton h-4 w-3/4"></div>
            </td>
          </tr>
        </template>
        <tr v-else-if="!items || items.length===0">
          <td :colspan="columns.length + ($slots.actions?1:0)">
            <slot name="empty"><div class="text-center text-base-content/60 py-6">No data</div></slot>
          </td>
        </tr>
        <tr v-else v-for="(row, idx) in items" :key="rowKey(row, idx)">
          <td v-for="col in columns" :key="col.key" class="align-top"
              :class="col.mono ? 'font-mono text-xs' : ''">
            <slot :name="`cell-${col.key}`" :row="row" :value="get(row,col.key)">
              {{ get(row, col.key) ?? '—' }}
            </slot>
          </td>
          <td v-if="$slots.actions" class="whitespace-nowrap text-right">
            <slot name="actions" :row="row" />
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
const props = defineProps({
  columns: { type: Array, required: true },
  items: Array,
  loading: Boolean,
  rowKey: { type: [String, Function], default: '_id' },
})
const get = (obj, path) => path.split('.').reduce((o, k) => o?.[k], obj)
const rowKey = (row, idx) => typeof props.rowKey === 'function' ? props.rowKey(row) : (row[props.rowKey] ?? idx)
</script>
