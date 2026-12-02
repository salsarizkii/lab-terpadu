import api from './axios'

export interface SidebarCounts {
  berita_acara: number
  pembayaran: number
  hasil_pengujian: number
  diskon: number
  pengguna: number
  sertifikat: number
}

export const notificationApi = {
  async getSidebarCounts(role?: string | null): Promise<SidebarCounts> {
    const { data } = await api.get<SidebarCounts>('/sidebar-counts', {
      params: role ? { role } : undefined,
    })
    return data
  },
}
