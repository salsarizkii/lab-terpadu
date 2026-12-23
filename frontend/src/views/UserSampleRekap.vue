<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeft } from '@lucide/vue'
import { toast } from 'vue-sonner'
import AppLayout from '../components/common/AppLayout.vue'
import PageHeader from '../components/common/PageHeader.vue'
import Card from '../components/common/Card.vue'
import Button from '../components/common/Button.vue'
import SkeletonDetail from '../components/common/SkeletonDetail.vue'
import RekapAnalisView from '../components/common/RekapAnalisView.vue'
import { beritaAcaraApi } from '../api/beritaAcara'
import { formTemplateApi } from '../api/formTemplate'
import type { FormField, Sample } from '../types'

const route = useRoute()
const router = useRouter()
const sample = ref<Sample | null>(null)
const fields = ref<FormField[]>([])
const loading = ref(true)

onMounted(async () => {
  try {
    const samples = await beritaAcaraApi.getSamples()
    sample.value = samples.find(s => s.id === Number(route.params.id)) || null
    const ba = sample.value?.berita_acara
    const templateIds = [...new Set([ba?.form_template_id, ba?.rekap_analis_template_id])].filter(Boolean) as number[]
    const templates = await Promise.all(templateIds.map(id => formTemplateApi.getPublicTemplate(id).catch(() => null)))
    fields.value = templates.flatMap(t => t?.fields || [])
  } catch {
    toast.error('Gagal memuat data rekap')
  } finally {
    loading.value = false
  }
})

// Jawaban pemohon ditambah isian analis, dengan nama pertanyaan sesuai urutan formulir
const entries = computed(() => {
  const ba = sample.value?.berita_acara
  const data: Record<string, any> = { ...(ba?.form_data || {}), ...(ba?.rekap_analis_data || {}) }
  const known = new Map(fields.value.map(f => [`field_${f.id}`, f]))
  const keys = [...known.keys(), ...Object.keys(data).filter(k => !known.has(k))]
  return keys
    .filter(k => known.get(k)?.type !== 'file')
    .map(k => ({
      key: k,
      label: known.get(k)?.label || `Isian ${k.replace('field_', '')}`,
      value: Array.isArray(data[k]) ? data[k].join(', ') : String(data[k] ?? ''),
    }))
    .filter(e => e.value !== '')
})
</script>

<template>
  <AppLayout>
    <PageHeader title="Hasil Rekap Analis" :subtitle="sample?.name" />

    <Button variant="outline" size="sm" class="back-button" @click="router.push('/user/samples')">
      <ArrowLeft :size="14" />
      Kembali
    </Button>

    <SkeletonDetail v-if="loading" />
    <Card v-else-if="!sample?.berita_acara">
      <p class="empty">Data rekap tidak ditemukan.</p>
    </Card>
    <template v-else>
      <Card>
        <RekapAnalisView :berita-acara="sample.berita_acara" />
      </Card>
      <Card v-if="entries.length" class="data-card">
        <h3 class="data-title">Data Rekap Analis</h3>
        <table class="data-table">
          <tbody>
            <tr v-for="e in entries" :key="e.key">
              <th scope="row">{{ e.label }}</th>
              <td>{{ e.value }}</td>
            </tr>
          </tbody>
        </table>
      </Card>
    </template>
  </AppLayout>
</template>

<style scoped>
.back-button { margin-bottom: 16px; }
.empty { color: #94a3b8; text-align: center; padding: 24px; margin: 0; }
.data-card { margin-top: 16px; }
.data-title { font-size: 15px; font-weight: 700; color: #0f172a; margin: 0 0 12px; }
.data-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.data-table th, .data-table td { padding: 8px 10px; border-bottom: 1px solid #f1f5f9; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
.data-table th { width: 40%; font-weight: 600; color: #475569; background: #f8fafc; }
.data-table td { color: #1e293b; white-space: pre-line; }
</style>
