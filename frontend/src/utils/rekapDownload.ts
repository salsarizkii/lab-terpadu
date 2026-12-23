import api from '../api/axios'
import { buildDownloadFilename, downloadBlob } from './download'
import type { BeritaAcara } from '../types'

export function rekapFileExt(ba: BeritaAcara): string {
  return (ba.berkas_ulang || '').split('.').pop()?.toLowerCase() || ''
}

export async function fetchRekapFile(url: string): Promise<Blob> {
  const { data } = await api.get<Blob>(url, { responseType: 'blob', timeout: 180000 })
  return data
}

// Rekap analis = file yang diunggah analis
export async function downloadRekapAnalis(ba: BeritaAcara): Promise<void> {
  const data = await fetchRekapFile(`/rekap-analis/${ba.id}/berkas`)
  downloadBlob(data, buildDownloadFilename('rekap_analis', ba.nomor_agenda, ba.id, rekapFileExt(ba)))
}
