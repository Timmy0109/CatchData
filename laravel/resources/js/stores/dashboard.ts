import { defineStore } from 'pinia'
import { ref } from 'vue'
import { dashboardApi } from '@/api/dashboard'
import type {
    CrawlerCalendarDay,
    CrawlerLog,
    DashboardStats,
    TokenTrendPoint,
} from '@/types'

export const useDashboardStore = defineStore('dashboard', () => {
    // ── State ──────────────────────────────────────────────
    const stats        = ref<DashboardStats | null>(null)
    const calendarData = ref<CrawlerCalendarDay[]>([])
    const tokenTrend   = ref<TokenTrendPoint[]>([])
    const logs         = ref<CrawlerLog[]>([])

    const loadingStats    = ref(false)
    const loadingCalendar = ref(false)
    const loadingToken    = ref(false)
    const loadingLogs     = ref(false)

    const errorStats    = ref<string | null>(null)
    const errorCalendar = ref<string | null>(null)
    const errorToken    = ref<string | null>(null)
    const errorLogs     = ref<string | null>(null)

    // ── Actions ────────────────────────────────────────────
    async function fetchStats(): Promise<void> {
        loadingStats.value = true
        errorStats.value   = null
        try {
            const res      = await dashboardApi.stats()
            stats.value    = res.data
        } catch {
            errorStats.value = '統計資料載入失敗，請稍後再試'
        } finally {
            loadingStats.value = false
        }
    }

    async function fetchCalendar(): Promise<void> {
        loadingCalendar.value = true
        errorCalendar.value   = null
        try {
            const res          = await dashboardApi.crawlerCalendar()
            calendarData.value = res.data
        } catch {
            errorCalendar.value = '日曆資料載入失敗，請稍後再試'
        } finally {
            loadingCalendar.value = false
        }
    }

    async function fetchTokenTrend(): Promise<void> {
        loadingToken.value = true
        errorToken.value   = null
        try {
            const res        = await dashboardApi.tokenTrend()
            tokenTrend.value = res.data
        } catch {
            errorToken.value = 'Token 趨勢載入失敗，請稍後再試'
        } finally {
            loadingToken.value = false
        }
    }

    async function fetchLogs(): Promise<void> {
        loadingLogs.value = true
        errorLogs.value   = null
        try {
            const res  = await dashboardApi.logs()
            logs.value = res.data
        } catch {
            errorLogs.value = '日誌載入失敗，請稍後再試'
        } finally {
            loadingLogs.value = false
        }
    }

    async function fetchAll(): Promise<void> {
        await Promise.all([
            fetchStats(),
            fetchCalendar(),
            fetchTokenTrend(),
        ])
    }

    return {
        stats,
        calendarData,
        tokenTrend,
        logs,
        loadingStats,
        loadingCalendar,
        loadingToken,
        loadingLogs,
        errorStats,
        errorCalendar,
        errorToken,
        errorLogs,
        fetchStats,
        fetchCalendar,
        fetchTokenTrend,
        fetchLogs,
        fetchAll,
    }
})
