import { PDFDocument } from 'pdf-lib'
import api from '../api/axios'
import { buildDownloadFilename, downloadBlob } from './download'
import type { BeritaAcara } from '../types'

async function fetchBerkas(id: number, url: string): Promise<ArrayBuffer> {
  const { data } = await api.get<ArrayBuffer>(url, {
    responseType: 'arraybuffer',
    timeout: 180000,
  })
  return data
}

async function mergeWithUploadedRekap(generated: Blob, ba: BeritaAcara): Promise<Blob> {
  const merged = await PDFDocument.load(await generated.arrayBuffer())
  const ext = (ba.berkas_ulang || '').split('.').pop()?.toLowerCase() || ''

  if (['jpg', 'jpeg', 'png'].includes(ext)) {
    const bytes = new Uint8Array(await fetchBerkas(ba.id, `/rekap-analis/${ba.id}/berkas`))
    const image = ext === 'png' ? await merged.embedPng(bytes) : await merged.embedJpg(bytes)
    const page = merged.addPage([595.28, 841.89])
    const { width, height } = page.getSize()
    const scale = Math.min(width / image.width, height / image.height, 1)
    page.drawImage(image, {
      x: (width - image.width * scale) / 2,
      y: (height - image.height * scale) / 2,
      width: image.width * scale,
      height: image.height * scale,
    })
    const buffer = new Uint8Array(await merged.save()).buffer
    return new Blob([buffer], { type: 'application/pdf' })
  }

  const url = ext === 'pdf'
    ? `/rekap-analis/${ba.id}/berkas`
    : `/rekap-analis/${ba.id}/berkas-pdf`
  const uploaded = await PDFDocument.load(new Uint8Array(await fetchBerkas(ba.id, url)))
  const pages = await merged.copyPages(uploaded, uploaded.getPageIndices())
  pages.forEach((page) => merged.addPage(page))

  const buffer = new Uint8Array(await merged.save()).buffer
  return new Blob([buffer], { type: 'application/pdf' })
}

export async function downloadRekapAnalis(ba: BeritaAcara, format: 'pdf' | 'docx' = 'pdf'): Promise<void> {
  const url = format === 'pdf'
    ? `/pdf-generate/rekap_analis/${ba.id}`
    : `/docx-generate/rekap_analis/${ba.id}`

  const { data } = await api.get<Blob>(url, {
    responseType: 'blob',
    timeout: 180000,
  })

  if (format !== 'pdf' || !ba.berkas_ulang) {
    downloadBlob(data, buildDownloadFilename('rekap_analis', ba.nomor_agenda, ba.id, format))
    return
  }

  let merged: Blob
  try {
    merged = await mergeWithUploadedRekap(data, ba)
  } catch {
    downloadBlob(data, buildDownloadFilename('rekap_analis', ba.nomor_agenda, ba.id, 'pdf'))
    return
  }

  downloadBlob(merged, buildDownloadFilename('rekap_analis', ba.nomor_agenda, ba.id, 'pdf'))
}
