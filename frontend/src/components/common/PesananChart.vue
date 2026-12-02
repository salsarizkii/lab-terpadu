<script setup lang="ts">
import { computed, ref } from 'vue'
import { Eye, EyeOff } from '@lucide/vue'
import type { PesananChart } from '../../api/admin'

const props = defineProps<{ chart: PesananChart }>()

const open = ref<string | null>(null)
const toggle = (l: string) => { open.value = open.value === l ? null : l }
const statusLabel: Record<string, string> = {
  pending: 'Menunggu Admin', admin_verified: 'Menunggu Penyelia', penyelia_verified: 'Proses Analis',
  rekap_ready: 'Rekap Siap', revision: 'Revisi', rejected: 'Ditolak', completed: 'Selesai',
}
const sLabel = (s: string) => statusLabel[s] ?? s
const detailTotal = computed(() => props.chart.data.reduce((a, d) => a + d.value, 0))

const max = computed(() => Math.max(1, ...props.chart.data.map(d => d.value)))
const fmt = (n: number) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(n)

// Timeline (line/area) geometry
const W = 320, H = 110, PAD = 8
const points = computed(() => {
  const d = props.chart.data
  const step = d.length > 1 ? (W - PAD * 2) / (d.length - 1) : 0
  return d.map((p, i) => ({
    x: d.length > 1 ? PAD + i * step : W / 2,
    y: H - PAD - (p.value / max.value) * (H - PAD * 2),
    ...p,
  }))
})
const linePath = computed(() => points.value.map((p, i) => `${i ? 'L' : 'M'}${p.x},${p.y}`).join(' '))
const areaPath = computed(() => {
  const first = points.value[0]
  const last = points.value[points.value.length - 1]
  if (!first || !last) return ''
  return `${linePath.value} L${last.x},${H - PAD} L${first.x},${H - PAD} Z`
})
</script>

<template>
  <div class="pc">
    <div class="pc-head">
      <h4>{{ chart.label }}</h4>
      <span class="pc-meta">{{ chart.total - chart.empty }}/{{ chart.total }} terisi</span>
    </div>

    <div v-if="chart.type === 'empty'" class="pc-empty">Belum ada data</div>

    <div v-else-if="chart.type === 'timeline'">
      <svg :viewBox="`0 0 ${W} ${H}`" class="pc-svg" role="img" :aria-label="`Tren ${chart.label} per bulan`">
        <path :d="areaPath" class="area" />
        <path :d="linePath" class="line" />
        <circle v-for="p in points" :key="p.label" :cx="p.x" :cy="p.y" r="3.5" class="dot"><title>{{ p.label }}: {{ p.value }}</title></circle>
      </svg>
      <div class="pc-xaxis"><span>{{ chart.data[0]?.label }}</span><span v-if="chart.data.length > 1">{{ chart.data[chart.data.length - 1]?.label }}</span></div>
      <div class="pc-note">Jumlah per bulan (puncak {{ max }})</div>
    </div>

    <div v-else class="bars">
      <div v-if="chart.summary" class="pc-summary">
        <span>Total <b>{{ fmt(chart.summary.sum) }}</b></span>
        <span>Rata-rata <b>{{ fmt(chart.summary.avg) }}</b></span>
        <span>Maks <b>{{ fmt(chart.summary.max) }}</b></span>
      </div>
      <template v-for="d in chart.data" :key="d.label">
        <div class="bar-row" :title="`${d.label}: ${d.value}`">
          <span class="bar-label">{{ d.label }}</span>
          <span class="bar-track"><span class="bar-fill" :style="{ width: (d.value / max) * 100 + '%' }"></span></span>
          <span class="bar-val">{{ d.value }}</span>
          <button v-if="d.items?.length" type="button" class="eye" :class="{ active: open === d.label }" :aria-expanded="open === d.label" :aria-label="`Lihat detail pemohon ${d.label}`" title="Lihat detail pemohon" @click="toggle(d.label)">
            <component :is="open === d.label ? EyeOff : Eye" :size="15" />
          </button>
        </div>
        <div v-if="open === d.label && d.items?.length" class="detail">
          <div v-for="(it, i) in d.items" :key="i" class="detail-item">
            <div class="d-top">
              <b>{{ it.nomor_agenda || 'Belum ada agenda' }}</b>
              <span class="d-status">{{ sLabel(it.status) }}</span>
            </div>
            <div class="d-sub"><b>{{ it.pemohon || '-' }}</b><span v-if="it.instansi"> · {{ it.instansi }}</span></div>
            <div class="d-sub">{{ it.judul || 'Tanpa judul' }}</div>
            <div v-if="it.email || it.telp" class="d-date">
              <span v-if="it.email">{{ it.email }}</span>
              <span v-if="it.telp">{{ it.telp }}</span>
            </div>
            <div v-if="it.tgl_masuk" class="d-date"><span>Datang/masuk {{ it.tgl_masuk }}</span></div>
            <div v-if="it.tgl_proses || it.tgl_assign" class="d-date">
              <span v-if="it.tgl_assign">Ditugaskan {{ it.tgl_assign }}</span>
              <span v-if="it.tgl_proses">Diproses {{ it.tgl_proses }}</span>
            </div>
          </div>
        </div>
      </template>
      <div v-if="chart.type === 'category' && chart.data.some(d => d.items)" class="pc-note">
        {{ chart.data.length }} petugas · {{ detailTotal }} penugasan · klik ikon mata untuk melihat detail pemohon
      </div>
      <div v-if="chart.type === 'category' && (chart.distinct ?? 0) > chart.data.length" class="pc-note">
        10 teratas dari {{ chart.distinct }} nilai
      </div>
    </div>
  </div>
</template>

<style scoped>
.pc-head { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; margin-bottom: 10px; }
.pc-head h4 { margin: 0; font-size: 14px; font-weight: 600; color: #1e293b; }
.pc-meta, .pc-note { font-size: 11px; color: #64748b; }
.pc-note { margin-top: 6px; }
.pc-empty { padding: 24px 0; text-align: center; color: #94a3b8; font-size: 13px; }
.pc-svg { width: 100%; height: auto; display: block; }
.area { fill: #1e3a5f; opacity: .12; }
.line { fill: none; stroke: #1e3a5f; stroke-width: 2; stroke-linejoin: round; }
.dot { fill: #1e3a5f; stroke: #fff; stroke-width: 1.5; }
.pc-xaxis { display: flex; justify-content: space-between; font-size: 11px; color: #64748b; }
.pc-summary { display: flex; flex-wrap: wrap; gap: 4px 12px; font-size: 11px; color: #64748b; margin-bottom: 8px; }
.pc-summary b { color: #1e293b; }
.bars { display: flex; flex-direction: column; gap: 6px; }
.bar-row { display: grid; grid-template-columns: minmax(70px, 34%) 1fr 28px 26px; align-items: center; gap: 8px; font-size: 12px; }
.bar-label { color: #334155; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.bar-track { background: #f1f5f9; border-radius: 4px; height: 12px; overflow: hidden; }
.bar-fill { display: block; height: 100%; background: #1e3a5f; border-radius: 4px; min-width: 2px; }
.bar-val { text-align: right; font-weight: 600; color: #1e293b; }
.eye { display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; border: 1px solid #e2e8f0; border-radius: 6px; background: #fff; color: #475569; cursor: pointer; padding: 0; }
.eye:hover, .eye.active { background: #1e3a5f; border-color: #1e3a5f; color: #fff; }
.detail { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 6px 10px; max-height: 220px; overflow-y: auto; }
.detail-item { padding: 6px 0; border-bottom: 1px solid #eef2f7; font-size: 12px; }
.detail-item:last-child { border-bottom: 0; }
.d-top { display: flex; justify-content: space-between; gap: 8px; color: #1e293b; }
.d-status { font-size: 11px; background: #e2e8f0; color: #334155; border-radius: 10px; padding: 1px 8px; white-space: nowrap; }
.d-sub { color: #475569; margin-top: 2px; }
.d-date { display: flex; gap: 10px; flex-wrap: wrap; color: #64748b; font-size: 11px; margin-top: 2px; }
</style>
