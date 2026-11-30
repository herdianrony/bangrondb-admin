<template>
  <div class="space-y-5">
    <UiPageHeader
      title="Tokens"
      description="Access TTL: 15 min · Refresh TTL: 30 days · rotate on refresh"
      :icon="KeyRoundIcon"
    >
      <template #actions>
        <UiButton size="sm" @click="load" variant="ghost">
          <RefreshCwIcon :size="14" /> Reload
        </UiButton>
      </template>
    </UiPageHeader>

    <div class="grid md:grid-cols-2 gap-4">
      <UiCard>
        <CardHeader class="pb-2">
          <CardTitle class="flex items-center gap-2 text-base font-semibold">
            <KeyRoundIcon :size="14" class="text-primary" />
            Active Refresh Tokens
          </CardTitle>
          <div class="flex items-end gap-2">
            <UiButton size="sm" variant="ghost" @click="load">
              <RefreshCwIcon :size="12" />
            </UiButton>
          </div>
        </CardHeader>
        <CardContent class="pt-0 p-2">
          <div class="overflow-auto max-h-72 pr-1 text-xs">
            <div v-for="t in tokens" :key="t.jti" class="bg-accent border border-border rounded-xl p-2.5 flex items-center justify-between">
              <div class="min-w-0">
                <div class="font-mono text-primary truncate">{{ (t.jti || '').slice(0, 20) }}…</div>
                <div class="text-foreground truncate">{{ t.username || t.user_id }} • {{ t.ip || '-' }}</div>
              </div>
              <UiButton size="sm" variant="ghost" @click="revoke(t.jti)">Revoke</UiButton>
            </div>
            <UiEmptyState v-if="tokens.length === 0" title="No active tokens" description="Refresh tokens muncul setelah user login" />
          </div>
        </CardContent>
      </UiCard>

      <UiCard>
        <CardHeader class="pb-2">
          <CardTitle class="flex items-center gap-2 text-base font-semibold">
            <BanIcon :size="14" class="text-destructive" />
            Token Blacklist
          </CardTitle>
          <div class="flex items-end gap-2">
            <UiButton size="sm" variant="ghost" @click="loadBlacklist">
              <RefreshCwIcon :size="12" />
            </UiButton>
          </div>
        </CardHeader>
        <CardContent class="pt-0 p-2">
          <div class="space-y-1 text-xs max-h-72 overflow-auto pr-1">
            <div v-for="b in blacklist" :key="b.jti" class="bg-accent border border-border rounded-lg p-2 flex justify-between">
              <span class="font-mono text-foreground">{{ (b.jti || '').slice(0, 16) }}…</span>
              <span class="text-foreground">{{ b.reason || 'revoked' }}</span>
            </div>
            <div v-if="blacklist.length === 0" class="text-center py-6 text-xs text-foreground">Blacklist kosong – good!</div>
          </div>
        </CardContent>
      </UiCard>
    </div>

    <UiCard>
      <CardContent class="p-4">
        <div class="flex items-center gap-2 mb-2">
          <ShieldIcon :size="14" class="text-foreground" />
          <b class="text-foreground">API Endpoints</b>
        </div>
        <div class="text-xs text-foreground leading-relaxed">
          POST /auth/login → access_token (15m) + refresh_token (30d)<br />
          POST /auth/refresh {refresh_token} → rotate<br />
          POST /auth/logout → revoke access+refresh (blacklist)<br />
          POST /auth/revoke {jti} → manual revoke<br />
          GET /auth/tokens · GET /auth/blacklist
        </div>
      </CardContent>
    </UiCard>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { KeyRound as KeyRoundIcon, RefreshCw as RefreshCwIcon, Shield as ShieldIcon, Ban as BanIcon } from '@lucide/vue'
import { UiPageHeader, UiCard, UiBadge, UiButton, UiEmptyState } from '@/Components/UI'
import { CardHeader, CardTitle, CardContent } from '@/components/ui/card'

const tokens = ref([])
const blacklist = ref([])

async function load() {
  const r = await axios.get('/auth/tokens')
  tokens.value = r.data.data || []
}
async function loadBlacklist() {
  const r = await axios.get('/auth/blacklist')
  blacklist.value = r.data.data || []
}
async function revoke(jti) {
  await axios.post('/auth/revoke', { jti })
  load()
  loadBlacklist()
}

onMounted(() => { load(); loadBlacklist() })
</script>
