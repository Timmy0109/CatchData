<script setup lang="ts">
import { computed, onMounted, onUnmounted } from 'vue'
import { useDashboardStore } from '@/stores/dashboard'
import type { CrawlerCalendarDay, CrawlerStatusValue, ScraperTriggerStatus } from '@/types'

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
    return `${day.date}\n狀態：${day.status_label}\n爬取：${day.total_rows} 筆`
}

// ── 手動觸發爬蟲 ──────────────────────────────────────────
const triggerStatusColor = computed<string>(() => {
    const s: ScraperTriggerStatus | undefined = store.trigger?.status
    if (s === 'running' || s === 'pending') return 'warning'
    if (s === 'done')   return 'success'
    if (s === 'failed') return 'error'
    return 'default'
})

const triggerStatusLabel = computed<string>(() => {
    const s = store.trigger?.status
    if (s === 'pending') return '排隊等待中'
    if (s === 'running') return '執行中…'
    if (s === 'done')    return `完成（${store.trigger?.total_rows ?? 0} 筆）`
    if (s === 'failed')  return '執行失敗'
    return '尚未觸發'
})

const isBusy = computed<boolean>(() =>
    store.loadingTrigger ||
    store.trigger?.status === 'pending' ||
    store.trigger?.status === 'running',
)

onMounted(() => store.fetchAll())
onUnmounted(() => {
    // store 內部 polling 會在非 pending/running 後自動停止
})
</script>

<template>
    <div>
        <!-- ── 統計卡片 ──────────────────────────────────── -->
        <v-row class="mb-2">
            <v-col v-for="card in statCards" :key="card.label" cols="12" sm="6" lg="4">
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

        <!-- ── 手動觸發爬蟲 ──────────────────────────────── -->
        <v-card class="mb-6">
            <v-card-title class="d-flex align-center pa-4">
                <v-icon class="mr-2" color="primary">mdi-play-circle-outline</v-icon>
                手動啟動爬蟲
            </v-card-title>
            <v-divider />
            <v-card-text>
                <div class="d-flex align-center ga-4 flex-wrap">
                    <v-btn
                        color="primary"
                        prepend-icon="mdi-spider-web"
                        :loading="isBusy"
                        :disabled="isBusy"
                        @click="store.triggerScraper()"
                    >
                        立即執行爬蟲
                    </v-btn>

                    <div class="d-flex align-center ga-2">
                        <v-chip
                            :color="triggerStatusColor"
                            size="small"
                            variant="tonal"
                            :prepend-icon="isBusy ? 'mdi-loading' : undefined"
                        >
                            {{ triggerStatusLabel }}
                        </v-chip>
                        <span
                            v-if="store.trigger?.created_at"
                            class="text-caption text-medium-emphasis"
                        >
                            觸發時間：{{ new Date(store.trigger.created_at).toLocaleString('zh-TW') }}
                        </span>
                    </div>
                </div>

                <v-alert
                    v-if="store.errorTrigger"
                    type="error"
                    variant="tonal"
                    class="mt-3"
                    density="compact"
                >
                    {{ store.errorTrigger }}
                </v-alert>

                <v-alert
                    v-if="store.trigger?.status === 'failed' && store.trigger?.error_message"
                    type="warning"
                    variant="tonal"
                    class="mt-3"
                    density="compact"
                >
                    錯誤：{{ store.trigger.error_message }}
                </v-alert>
            </v-card-text>
        </v-card>

        <!-- ── 14 天爬蟲狀態日曆 ─────────────────────────── -->
        <v-card>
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
</style>
