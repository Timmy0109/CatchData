<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { useDashboardStore } from '@/stores/dashboard'
import type { CrawlerCalendarDay, CrawlerStatusValue } from '@/types'

const store = useDashboardStore()

// ── 統計卡片 ──────────────────────────────────────────────
interface StatCard {
    label: string
    value: string | number
    icon: string
    color: string
}

const statCards = computed<StatCard[]>(() => [
    {
        label: '上架商品數',
        value: store.stats?.total_products ?? 0,
        icon:  'mdi-package-variant-closed',
        color: 'primary',
    },
    {
        label: '有效出發日期',
        value: store.stats?.total_prices ?? 0,
        icon:  'mdi-calendar-month',
        color: 'secondary',
    },
    {
        label: '今日爬取筆數',
        value: store.stats?.today_scraped ?? 0,
        icon:  'mdi-spider-web',
        color: 'success',
    },
    {
        label: '今日 Token',
        value: (store.stats?.today_token_used ?? 0).toLocaleString(),
        icon:  'mdi-lightning-bolt',
        color: 'warning',
    },
])

// ── 日曆格 ────────────────────────────────────────────────
const legend = [
    { class: 'cell-success', label: '成功' },
    { class: 'cell-failed',  label: '失敗' },
    { class: 'cell-running', label: '執行中' },
    { class: 'cell-none',    label: '未執行' },
]

function cellClass(status: CrawlerStatusValue): Record<string, boolean> {
    return {
        'cell-success': status === 1,
        'cell-failed':  status === 2,
        'cell-running': status === 0,
        'cell-none':    status === -1,
    }
}

function formatDay(dateStr: string): string {
    const d = new Date(dateStr)
    return `${d.getMonth() + 1}/${d.getDate()}`
}

function calendarTooltip(day: CrawlerCalendarDay): string {
    return `${day.date}\n狀態：${day.status_label}\n爬取：${day.total_rows} 筆\nToken：${day.token_used.toLocaleString()}`
}

// ── Token 折線圖 SVG ──────────────────────────────────────
const SVG_W = 800
const SVG_H = 140
const PAD   = 10

interface SvgPoint { x: number; y: number }

const tokenPoints = computed<SvgPoint[]>(() => {
    if (!store.tokenTrend.length) return []
    const maxVal = Math.max(...store.tokenTrend.map(d => d.token_used), 1)
    const n      = store.tokenTrend.length
    return store.tokenTrend.map((d, i) => ({
        x: PAD + (i / (n - 1 || 1)) * (SVG_W - PAD * 2),
        y: SVG_H - PAD - (d.token_used / maxVal) * (SVG_H - PAD * 2),
    }))
})

const tokenPolyline = computed<string>(() =>
    tokenPoints.value.map(p => `${p.x},${p.y}`).join(' '),
)

const tokenArea = computed<string>(() => {
    const pts = tokenPoints.value
    if (!pts.length) return ''
    const last  = pts[pts.length - 1]
    const first = pts[0]
    return [
        ...pts.map(p => `${p.x},${p.y}`),
        `${last.x},${SVG_H}`,
        `${first.x},${SVG_H}`,
    ].join(' ')
})

const tokenAxisDates = computed<string[]>(() => {
    const t    = store.tokenTrend
    if (!t.length) return []
    const step = Math.max(1, Math.floor(t.length / 5))
    return t
        .filter((_, i) => i % step === 0 || i === t.length - 1)
        .map(d => d.date.slice(5))
})

onMounted(() => store.fetchAll())
</script>

<template>
    <div>
        <!-- ── 統計卡片 ──────────────────────────────────── -->
        <v-row class="mb-2">
            <v-col v-for="card in statCards" :key="card.label" cols="12" sm="6" lg="3">
                <v-card :color="card.color" variant="tonal">
                    <v-card-text>
                        <div class="d-flex align-center justify-space-between">
                            <div>
                                <div class="text-caption text-medium-emphasis mb-1">
                                    {{ card.label }}
                                </div>
                                <div class="text-h4 font-weight-bold">
                                    {{ store.loadingStats ? '—' : card.value }}
                                </div>
                            </div>
                            <v-icon :color="card.color" size="40">{{ card.icon }}</v-icon>
                        </div>
                    </v-card-text>
                </v-card>
            </v-col>
        </v-row>

        <!-- ── 14 天爬蟲狀態日曆 ─────────────────────────── -->
        <v-card class="mb-6">
            <v-card-title class="d-flex align-center pa-4">
                <v-icon class="mr-2" color="primary">mdi-calendar-check</v-icon>
                近 14 天爬蟲暫存表狀態
                <v-spacer />
                <v-btn
                    icon="mdi-refresh"
                    variant="text"
                    size="small"
                    :loading="store.loadingCalendar"
                    @click="store.fetchCalendar()"
                />
            </v-card-title>
            <v-divider />
            <v-card-text>
                <div class="crawler-grid">
                    <div
                        v-for="day in store.calendarData"
                        :key="day.date"
                        class="crawler-cell"
                    >
                        <v-tooltip :text="calendarTooltip(day)" location="top">
                            <template #activator="{ props }">
                                <div
                                    v-bind="props"
                                    class="cell-inner"
                                    :class="cellClass(day.status)"
                                >
                                    <span class="date-label">{{ formatDay(day.date) }}</span>
                                    <span class="row-label">
                                        {{ day.total_rows > 0 ? day.total_rows : '' }}
                                    </span>
                                </div>
                            </template>
                        </v-tooltip>
                    </div>
                </div>
                <!-- 圖例 -->
                <div class="d-flex align-center ga-4 mt-3 flex-wrap">
                    <div
                        v-for="leg in legend"
                        :key="leg.label"
                        class="d-flex align-center ga-1"
                    >
                        <div class="legend-dot" :class="leg.class" />
                        <span class="text-caption">{{ leg.label }}</span>
                    </div>
                </div>
            </v-card-text>
        </v-card>

        <!-- ── Token 消耗折線圖 ───────────────────────────── -->
        <v-card>
            <v-card-title class="d-flex align-center pa-4">
                <v-icon class="mr-2" color="secondary">mdi-chart-line</v-icon>
                近 30 天 Gemini Token 消耗
                <v-spacer />
                <v-btn
                    icon="mdi-refresh"
                    variant="text"
                    size="small"
                    :loading="store.loadingToken"
                    @click="store.fetchTokenTrend()"
                />
            </v-card-title>
            <v-divider />
            <v-card-text>
                <div
                    v-if="store.tokenTrend.length === 0"
                    class="text-center py-8 text-medium-emphasis"
                >
                    暫無 Token 消耗資料
                </div>
                <div v-else class="token-chart-wrap">
                    <svg
                        viewBox="0 0 800 160"
                        preserveAspectRatio="none"
                        class="token-svg"
                    >
                        <line
                            v-for="i in 4"
                            :key="i"
                            x1="0"
                            :y1="i * 32"
                            x2="800"
                            :y2="i * 32"
                            stroke="#e0e0e0"
                            stroke-width="1"
                        />
                        <polyline
                            :points="tokenPolyline"
                            fill="none"
                            stroke="#0288D1"
                            stroke-width="2.5"
                            stroke-linejoin="round"
                            stroke-linecap="round"
                        />
                        <polygon :points="tokenArea" fill="rgba(2,136,209,0.10)" />
                        <circle
                            v-for="(pt, i) in tokenPoints"
                            :key="i"
                            :cx="pt.x"
                            :cy="pt.y"
                            r="3.5"
                            fill="#0288D1"
                            stroke="white"
                            stroke-width="1.5"
                        />
                    </svg>
                    <div class="token-x-axis">
                        <span
                            v-for="(d, i) in tokenAxisDates"
                            :key="i"
                            class="text-caption text-medium-emphasis"
                        >
                            {{ d }}
                        </span>
                    </div>
                </div>
            </v-card-text>
        </v-card>
    </div>
</template>

<style scoped>
.crawler-grid {
    display: grid;
    grid-template-columns: repeat(14, 1fr);
    gap: 6px;
}
.crawler-cell { aspect-ratio: 1; }
.cell-inner {
    width: 100%; height: 100%;
    border-radius: 8px;
    display: flex; flex-direction: column;
    align-items: center; justify-content: center;
    cursor: default; font-size: 11px;
    transition: transform .15s;
}
.cell-inner:hover { transform: scale(1.12); }
.date-label { font-weight: 600; }
.row-label  { font-size: 10px; opacity: .75; }
.cell-success { background: #C8E6C9; color: #1B5E20; }
.cell-failed  { background: #FFCDD2; color: #B71C1C; }
.cell-running { background: #FFF9C4; color: #F57F17; }
.cell-none    { background: #ECEFF1; color: #90A4AE; }
.legend-dot   { width: 12px; height: 12px; border-radius: 3px; }
.token-chart-wrap { padding: 8px 0; }
.token-svg { width: 100%; height: 160px; display: block; }
.token-x-axis {
    display: flex; justify-content: space-between;
    padding: 4px 10px 0;
}
</style>
