<script setup>
import { Table, TableHeader, TableBody, TableRow, TableHead, TableCell } from '@/components/ui/table'
import { Skeleton } from '@/components/ui/skeleton'

const props = defineProps({
  columns: { type: Array, required: true },
  items: Array,
  loading: Boolean,
  rowKey: { type: [String, Function], default: '_id' },
  zebra: { type: Boolean, default: true },
  size: { type: String, default: 'sm' },
})
const get = (obj, path) => path.split('.').reduce((o, k) => o?.[k], obj)
const rowKey = (row, idx) => typeof props.rowKey === 'function' ? props.rowKey(row) : (row[props.rowKey] ?? idx)
</script>

<template>
  <div class="rounded-lg border border-border bg-card">
    <Table>
      <TableHeader>
        <TableRow class="hover:bg-transparent">
          <TableHead v-for="col in columns" :key="col.key">{{ col.label }}</TableHead>
          <TableHead v-if="$slots.actions" class="text-right">Actions</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <template v-if="loading">
          <TableRow v-for="i in 3" :key="'s'+i">
            <TableCell :colspan="columns.length + ($slots.actions?1:0)">
              <Skeleton class="h-4 w-3/4" />
            </TableCell>
          </TableRow>
        </template>
        <TableRow v-else-if="!items || items.length===0">
          <TableCell :colspan="columns.length + ($slots.actions?1:0)">
            <slot name="empty"><div class="text-center text-muted-foreground py-6">No data</div></slot>
          </TableCell>
        </TableRow>
        <TableRow v-else v-for="(row, idx) in items" :key="rowKey(row, idx)">
          <TableCell v-for="col in columns" :key="col.key" class="align-top" :class="col.mono ? 'font-mono text-xs' : ''">
            <slot :name="`cell-${col.key}`" :row="row" :value="get(row,col.key)">
              {{ get(row, col.key) ?? '—' }}
            </slot>
          </TableCell>
          <TableCell v-if="$slots.actions" class="whitespace-nowrap text-right">
            <slot name="actions" :row="row" />
          </TableCell>
        </TableRow>
      </TableBody>
    </Table>
  </div>
</template>
