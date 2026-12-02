<script setup lang="ts">
import { computed, ref } from 'vue'
import Button from './Button.vue'
import Modal from './Modal.vue'
import { beritaAcaraApi } from '../../api/beritaAcara'
import { useAuthStore } from '../../stores/authStore'
import type { BeritaAcara } from '../../types'
import { toast } from 'vue-sonner'

const props = defineProps<{
  beritaAcara: BeritaAcara
}>()

const emit = defineEmits<{
  updated: [beritaAcara: BeritaAcara]
}>()

const auth = useAuthStore()
const showConfirm = ref(false)
const submitting = ref(false)
const sampleAnswer = ref<'sudah' | 'belum' | null>(null)

const canUpdate = computed(() =>
  auth.hasPermission('penyerahan_sample') &&
  !props.beritaAcara.sample_submitted &&
  props.beritaAcara.status !== 'completed'
)

function formatSampleDate(iso?: string | null): string {
  if (!iso) return '-'
  return new Date(iso).toLocaleString('id-ID', {
    day: '2-digit',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

function openConfirm() {
  sampleAnswer.value = null
  showConfirm.value = true
}

async function confirmSubmitted() {
  if (sampleAnswer.value === 'belum') {
    showConfirm.value = false
    sampleAnswer.value = null
    toast.warning('Jangan lupa update di sistem jika sampel sudah diserahkan.')
    return
  }
  submitting.value = true
  try {
    const updated = await beritaAcaraApi.markSampleSubmitted(props.beritaAcara.id)
    toast.success(`Sampel sudah diserahkan pada ${formatSampleDate(updated.sample_submitted_at)}`)
    showConfirm.value = false
    sampleAnswer.value = null
    emit('updated', updated)
  } catch (e: any) {
    toast.error(e.response?.data?.message || 'Gagal memperbarui status penyerahan sampel')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div>
    <div v-if="beritaAcara.sample_submitted" class="sample-status sample-status--done">
      <div class="sample-status__title">Sampel sudah diserahkan pada {{ formatSampleDate(beritaAcara.sample_submitted_at) }}</div>
    </div>
    <div v-else>
      <div class="sample-status sample-status--pending">
        <div class="sample-status__title">Sampel belum diserahkan</div>
        <p class="sample-status__desc">Jangan lupa update di sistem jika sampel sudah diserahkan/diterima.</p>
      </div>
      <div v-if="canUpdate" class="action-group">
        <Button @click="openConfirm">Update Penyerahan Sampel</Button>
      </div>
    </div>

    <Modal :show="showConfirm" title="Konfirmasi Submit" size="sm" :closable="false">
      <p class="sample-confirm-question">Apakah Anda yakin ingin menandai sampel sudah diserahkan?</p>
      <div class="sample-question">
        <p class="sample-question__label">
          Apakah sampel sudah diserahkan?
          <span class="sample-question__optional">(opsional)</span>
        </p>
        <div class="sample-question__options">
          <label class="radio-option" :class="{ 'radio-option--active': sampleAnswer === 'sudah' }">
            <input type="radio" value="sudah" v-model="sampleAnswer" />
            <span>Sudah</span>
          </label>
          <label class="radio-option" :class="{ 'radio-option--active': sampleAnswer === 'belum' }">
            <input type="radio" value="belum" v-model="sampleAnswer" />
            <span>Belum</span>
          </label>
        </div>
      </div>
      <template #footer>
        <Button variant="outline" @click="showConfirm = false">Batal</Button>
        <Button variant="success" :loading="submitting" @click="confirmSubmitted">Ya, Submit</Button>
      </template>
    </Modal>
  </div>
</template>

<style scoped>
.sample-status {
  border-radius: 8px;
  padding: 14px 16px;
}
.sample-status--done {
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
}
.sample-status--done .sample-status__title {
  color: #15803d;
}
.sample-status--pending {
  background: var(--color-warning-bg);
  border: 1px solid var(--color-warning-border);
  margin-bottom: 16px;
}
.sample-status__title {
  font-size: 14px;
  font-weight: 600;
  color: var(--color-warning);
}
.sample-status__desc {
  font-size: 13px;
  color: #a16207;
  margin: 4px 0 0;
}
.sample-confirm-question {
  font-size: 15px;
  color: var(--color-text);
  margin: 0;
}
.sample-question {
  margin-top: 20px;
  padding: 14px 16px;
  background: #f8fafc;
  border: 1px solid var(--color-border);
  border-radius: 8px;
}
.sample-question__label {
  font-size: 14px;
  font-weight: 600;
  color: var(--color-text);
  margin: 0 0 10px;
}
.sample-question__optional {
  font-size: 12px;
  font-weight: 400;
  color: var(--color-text-muted);
}
.sample-question__options {
  display: flex;
  gap: 10px;
}
.radio-option {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 8px 12px;
  border: 1px solid var(--color-border);
  border-radius: 8px;
  background: var(--color-surface);
  font-size: 14px;
  font-weight: 500;
  color: var(--color-text-secondary);
  cursor: pointer;
  transition: var(--transition);
}
.radio-option input {
  accent-color: var(--color-accent);
}
.radio-option--active {
  border-color: var(--color-accent);
  background: var(--color-accent-soft);
  color: var(--color-accent);
}
.action-group {
  display: flex;
  gap: 12px;
  margin-top: 16px;
}
</style>
