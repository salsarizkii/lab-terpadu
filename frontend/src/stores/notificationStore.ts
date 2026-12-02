import { defineStore } from 'pinia'
import { ref } from 'vue'
import { notificationApi, type SidebarCounts } from '../api/notification'

const EMPTY: SidebarCounts = {
  berita_acara: 0,
  pembayaran: 0,
  hasil_pengujian: 0,
  diskon: 0,
  pengguna: 0,
  sertifikat: 0,
}

export const useNotificationStore = defineStore('notification', () => {
  const counts = ref<SidebarCounts>({ ...EMPTY })
  const loading = ref(false)

  async function fetchCounts(role?: string | null) {
    loading.value = true
    try {
      counts.value = await notificationApi.getSidebarCounts(role)
    } catch {
      counts.value = { ...EMPTY }
    } finally {
      loading.value = false
    }
  }

  function reset() {
    counts.value = { ...EMPTY }
  }

  return { counts, loading, fetchCounts, reset }
})
