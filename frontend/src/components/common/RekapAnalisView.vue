<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { Download } from '@lucide/vue'
import Badge from './Badge.vue'
import Button from './Button.vue'
import { downloadRekapAnalis, fetchRekapFile, rekapFileExt } from '../../utils/rekapDownload'
import type { BeritaAcara } from '../../types'
import { toast } from 'vue-sonner'

const props = defineProps<{
  beritaAcara: BeritaAcara
}>()

function formatPrice(val: number | string) {
  return new Intl.NumberFormat('id-ID').format(Math.round(Number(val) || 0))
}

const downloadingRekap = ref(false)

async function handleDownloadRekap() {
  downloadingRekap.value = true
  try {
    await downloadRekapAnalis(props.beritaAcara)
    toast.success('Rekap analis berhasil diunduh')
  } catch {
    toast.error('Gagal mengunduh rekap analis')
  } finally {
    downloadingRekap.value = false
  }
}

const previewUrl = ref('')
const previewError = ref(false)
const ext = computed(() => rekapFileExt(props.beritaAcara))
const isImage = computed(() => ['jpg', 'jpeg', 'png'].includes(ext.value))

function clearPreview() {
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
  previewUrl.value = ''
}

watch(() => props.beritaAcara.berkas_ulang, async (path) => {
  clearPreview()
  previewError.value = false
  // .doc lama tidak bisa dipratinjau, hanya diunduh
  if (!path || ext.value === 'doc') return
  try {
    const endpoint = ext.value === 'docx' ? 'berkas-pdf' : 'berkas'
    const blob = await fetchRekapFile(`/rekap-analis/${props.beritaAcara.id}/${endpoint}`)
    previewUrl.value = URL.createObjectURL(blob)
  } catch {
    previewError.value = true
  }
}, { immediate: true })

onBeforeUnmount(clearPreview)
</script>

<template>
  <div class="rekap-detail">
    <div class="rekap-info-row">
      <span class="rekap-label">Pemohon</span>
      <span class="rekap-value">{{ beritaAcara.user?.name || beritaAcara.nama_pemohon || '-' }}</span>
    </div>
    <div class="rekap-info-row">
      <span class="rekap-label">Judul Penelitian</span>
      <span class="rekap-value">{{ beritaAcara.judul_penelitian || '-' }}</span>
    </div>

    <div class="rekap-section">
      <h4 class="rekap-section-title">File Rekap Analis</h4>
      <p v-if="!beritaAcara.berkas_ulang" class="rekap-value">Analis belum mengunggah file rekap.</p>
      <template v-else>
        <img v-if="previewUrl && isImage" :src="previewUrl" alt="Rekap analis" class="rekap-preview" />
        <iframe v-else-if="previewUrl" :src="previewUrl" title="Rekap analis" class="rekap-preview rekap-preview--doc" />
        <p v-else-if="previewError || ext === 'doc'" class="rekap-value">Pratinjau tidak tersedia, silakan unduh file.</p>
        <p v-else class="rekap-value">Memuat pratinjau...</p>
      </template>
    </div>

    <div v-if="beritaAcara.custom_items?.length" class="rekap-section">
      <h4 class="rekap-section-title">Rincian Biaya Tambahan</h4>
      <div v-for="(ci, idx) in beritaAcara.custom_items" :key="idx" class="rekap-item-row">
        <span>{{ ci.name }}</span>
        <span>Rp {{ formatPrice(ci.amount) }}</span>
      </div>
    </div>

    <div v-if="beritaAcara.biaya" class="rekap-info-row rekap-total">
      <span class="rekap-label">Total Biaya</span>
      <span class="rekap-value rekap-value--bold">Rp {{ formatPrice(beritaAcara.biaya) }}</span>
    </div>

    <div v-if="beritaAcara.keterangan" class="rekap-info-row">
      <span class="rekap-label">Keterangan</span>
      <span class="rekap-value">{{ beritaAcara.keterangan }}</span>
    </div>

    <div v-if="beritaAcara.berkas_ulang" class="rekap-download-row">
      <Button size="sm" :loading="downloadingRekap" @click="handleDownloadRekap">
        <Download :size="14" />
        Download Rekap Analis
      </Button>
    </div>

    <div class="rekap-section">
      <h4 class="rekap-section-title">Pembayaran</h4>
      <div class="rekap-info-row">
        <span class="rekap-label">Status</span>
        <Badge
          :type="beritaAcara.payment?.status === 'approved' ? 'success' : beritaAcara.payment?.status === 'rejected' ? 'danger' : 'warning'"
          :text="beritaAcara.payment?.status === 'approved' ? 'Lunas' : beritaAcara.payment?.status === 'rejected' ? 'Ditolak' : 'Diajukan'"
        />
      </div>
      <div v-if="beritaAcara.payment?.discount_approved" class="rekap-info-row">
        <span class="rekap-label">Diskon Disetujui</span>
        <span class="rekap-value">Rp {{ formatPrice(beritaAcara.payment.discount_approved) }}</span>
      </div>
    </div>
  </div>
</template>

<style scoped>
.rekap-detail { display: flex; flex-direction: column; gap: 10px; }
.rekap-info-row { display: flex; justify-content: space-between; align-items: center; padding: 4px 0; }
.rekap-label { font-size: 13px; font-weight: 600; color: #475569; }
.rekap-value { font-size: 13px; color: #1e293b; text-align: right; word-break: break-word; }
.rekap-value--bold { font-weight: 700; }
.rekap-download-row { margin-top: 8px; }
.rekap-section { margin-top: 12px; padding-top: 12px; border-top: 1px solid #e2e8f0; }
.rekap-section-title { font-size: 14px; font-weight: 700; color: #0f172a; margin: 0 0 8px; }
.rekap-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.rekap-td-label { padding: 6px 8px; font-weight: 600; color: #475569; background: #f8fafc; border-bottom: 1px solid #f1f5f9; width: 40%; }
.rekap-td-value { padding: 6px 8px; color: #1e293b; border-bottom: 1px solid #f1f5f9; }
.rekap-item-row { display: flex; justify-content: space-between; padding: 4px 0; font-size: 13px; color: #1e293b; }
.rekap-total { margin-top: 4px; padding-top: 8px; border-top: 1px solid #cbd5e1; }
.rekap-preview { max-width: 100%; border: 1px solid #e2e8f0; border-radius: 8px; }
.rekap-preview--doc { width: 100%; height: 520px; }
</style>
