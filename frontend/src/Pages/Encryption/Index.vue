<template>
  <div class="space-y-5">
    <UiPageHeader
      title="Encryption"
      description="Configure AES-256-GCM encryption with searchable blind index."
      :icon="KeyRoundIcon"
    >

    <div class="grid lg:grid-cols-2 gap-4">
      <UiCard>
        <CardContent class="p-4 space-y-4">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <div class="block text-xs font-medium text-foreground mb-1.5">Database</div>
              <UiInput v-model="db" class="w-full" />
            </div>
            <div>
              <div class="block text-xs font-medium text-foreground mb-1.5">Collection</div>
              <UiInput v-model="col" class="w-full" />
            </div>
          </div>
          <div>
            <div class="block text-xs font-medium text-foreground mb-1.5">Encryption Key</div>
            <UiInput v-model="key" class="font-mono w-full" placeholder="32+ char secret" />
          </div>
          <div>
            <div class="block text-xs font-medium text-foreground mb-1.5">Searchable Fields</div>
            <UiInput v-model="fields" class="w-full" placeholder="email, phone" />
          </div>
          <div class="flex items-center gap-2">
            <input type="checkbox" v-model="hash" class="rounded" />
            <label class="text-sm text-foreground">Hash SHA-256 (recommended)</label>
          </div>
          <UiButton @click="save" class="w-full">
            <ShieldIcon :size="16" />
            Apply & Save
          </UiButton>
          <p class="text-xs text-muted-foreground">Kunci enkripsi TIDAK disimpan di database. Simpan di .env atau secret manager.</p>
          <div v-if="msg" class="badge badge-success flex items-center gap-2">
            <CheckCircleIcon :size="14" />
            {{ msg }}
          </div>
        </CardContent>
      </UiCard>

      <UiCard>
        <CardHeader>
          <CardTitle class="text-base font-semibold">Technical Notes</CardTitle>
        </CardHeader>
        <CardContent class="pt-0 space-y-2">
          <ul class="text-sm text-foreground space-y-2 list-disc pl-5">
            <li>AES-256-GCM, PBKDF2 SHA-256 key derivation</li>
            <li>Random IV per encryption, Base64 payload</li>
            <li>Searchable = blind index in additional column</li>
            <li>Unique constraint requires searchable=true</li>
            <li>saveConfiguration() called automatically</li>
          </ul>
          <div class="rounded-md border border-border bg-muted p-2 mt-2 overflow-auto">
            <pre class="text-xs text-foreground font-mono whitespace-pre-wrap">$col->setEncryptionKey($_ENV['KEY']);
$col->setSearchableFields(['email','phone'], true);
$col->saveConfiguration();</pre>
          </div>
        </CardContent>
      </UiCard>
    </div>
    </UiPageHeader>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import axios from 'axios'
import { KeyRound as KeyRoundIcon, Shield as ShieldIcon, CheckCircle as CheckCircleIcon } from '@lucide/vue'
import { UiPageHeader, UiCard, UiBadge, UiButton, UiInput } from '@/Components/UI'
import { CardHeader, CardTitle, CardContent } from '@/components/ui/card'

const db = ref('app')
const col = ref('users')
const key = ref('')
const fields = ref('email, phone')
const hash = ref(true)
const msg = ref('')

async function save() {
  await axios.post(`/databases/${db.value}/collections/${col.value}/encryption`, {
    key: key.value || null,
    searchable: fields.value.split(',').map(s => s.trim()).filter(Boolean),
    hash: hash.value
  })
  msg.value = 'Konfigurasi enkripsi berhasil disimpan'
  setTimeout(() => msg.value = '', 2500)
}
</script>
