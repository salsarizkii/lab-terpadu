<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import AppLayout from '../components/common/AppLayout.vue'
import Card from '../components/common/Card.vue'
import Badge from '../components/common/Badge.vue'
import SkeletonTable from '../components/common/SkeletonTable.vue'
import Button from '../components/common/Button.vue'
import { beritaAcaraApi } from '../api/beritaAcara'
import type { Sample } from '../types'
import { toast } from 'vue-sonner'
import { Eye } from '@lucide/vue'
import { formatDateTime } from '../utils/date'

const samples = ref<Sample[]>([])
const loading = ref(true)
const router = useRouter()

function hasRekap(s: Sample): boolean {
  return !!s.berita_acara?.berkas_ulang || Object.keys(s.berita_acara?.rekap_analis_data || {}).length > 0
}

function isMenungguVerifikasi(s: Sample): boolean {
  const p = s.berita_acara?.payment
  return !!p && p.status === 'pending' && !!p.payment_proof
}

function isLunas(s: Sample): boolean {
  return s.berita_acara?.payment?.status === 'approved'
}

onMounted(async () => {
  try {
    samples.value = await beritaAcaraApi.getSamples()
  } catch {
    toast.error('Gagal memuat data hasil pengujian')
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <AppLayout>
    <div>
      <div class="page-header">
        <h1>Hasil Pengujian Saya</h1>
      </div>

      <Card>
        <SkeletonTable v-if="loading" :cols="4" :rows="5" />

        <div v-else class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>Nama Hasil Pengujian</th>
                <th>Jumlah</th>
                <th>Rekap</th>
                <th>Diajukan</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="s in samples" :key="s.id">
                <td>{{ s.name }}</td>
                <td>{{ s.quantity || '-' }} {{ s.unit || '' }}</td>
                <td>
                  <span v-if="hasRekap(s)" class="rekap-badge">Selesai</span>
                  <span v-else class="text-muted">-</span>
                </td>
                <td class="td-date">{{ formatDateTime(s.created_at) }}</td>
                <td>
                  <Button v-if="hasRekap(s) || isLunas(s)" size="sm" variant="outline" @click="router.push(`/user/samples/${s.id}`)">
                    <Eye :size="14" style="margin-right:4px" /> Lihat Rekap
                  </Button>
                  <Badge v-else-if="isMenungguVerifikasi(s)" type="warning" text="Menunggu verifikasi pembayaran" />
                  <Button v-else-if="s.berita_acara?.payment" size="sm" @click="router.push(`/user/payments/${s.berita_acara!.payment!.id}`)">
                    Bayar
                  </Button>
                  <span v-else class="text-muted">Menunggu</span>
                </td>
              </tr>
              <tr v-if="samples.length === 0">
                <td colspan="5" class="empty-cell">Belum ada hasil pengujian yang lunas</td>
              </tr>
            </tbody>
          </table>
        </div>
      </Card>
    </div>
  </AppLayout>
</template>

<style scoped>
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
.page-header h1 { font-size: 24px; font-weight: 700; color: #1e293b; margin: 0; }
.table-wrap { overflow-x: auto; }
.table { width: 100%; border-collapse: collapse; font-size: 14px; }
.table th { text-align: left; padding: 12px; background: #f8fafc; color: #475569; font-weight: 600; border-bottom: 2px solid #e2e8f0; }
.table td { padding: 12px; border-bottom: 1px solid #f1f5f9; }
.td-date { white-space: nowrap; }
.empty-cell { text-align: center; color: #94a3b8; padding: 40px; }
.text-muted { color: #94a3b8; font-size: 13px; }
.rekap-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; background: #dcfce7; color: #15803d; }
</style>
