export function buildDownloadFilename(
  type: string,
  nomorAgenda?: string | null,
  fallbackId?: number | string | null,
  ext = 'pdf',
): string {
  const raw = nomorAgenda && String(nomorAgenda).trim()
    ? String(nomorAgenda).trim()
    : fallbackId != null
      ? String(fallbackId)
      : 'dokumen'

  const safe = raw.replace(/[^A-Za-z0-9._-]+/g, '_').replace(/^_+|_+$/g, '')

  return `${type}_${safe || 'dokumen'}.${ext}`
}

export function downloadBlob(blob: Blob, filename: string): void {
  const url = window.URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename
  document.body.appendChild(a)
  a.click()
  a.remove()
  setTimeout(() => window.URL.revokeObjectURL(url), 1000)
}
