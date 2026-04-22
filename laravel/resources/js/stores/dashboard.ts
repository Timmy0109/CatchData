import { defineStore } from 'pinia'
import { ref } from 'vue'
import { dashboardApi, scraperApi } from '@/api/dashboard'
import type {
    CrawlerCalendarDay,
    CrawlerLog,
    DashboardStats,
    ScraperTrigger,
} from '@/types'

export const useDashboardStore = defineStore('dashboard', () => {
    // ── State ──────────────────────────────────────────────
    const stats        = ref<DashboardStats | null>(null)
    const calendarData = ref<CrawlerCalendarDay[]>([])
    const logs         = ref<CrawlerLog[]>([])
    const trigger      = ref<ScraperTrigger | null>(null)

    const loadingStats    = ref(false)
    const loadingCalendar = ref(false)
    const loadingLogs     = ref(false)
    const loadingTrigger  = ref(false)

    const errorStats    = ref<string | null>(null)
    const errorCalendar = ref<string | null>(null)
    const errorLogs     = ref<string | null>(null)
    const errorTrigger  = ref<string | null>(null)

    let _pollTimer: ReturnType<typeof setTimeout> | null = null

    // ── Actions ────────────────────────────────────────────
    async function fetchStats(): Promise<void> {
        loadingStats.value = true
        errorStats.value   = null
        try {
            const res   = await dashboardApi.stats()
            stats.value = res.data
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

    async function fetchTriggerStatus(): Promise<void> {
        try {
            const res      = await scraperApi.status()
            trigger.value  = res.data
        } catch {
            // 靜默失敗，不影響主頁顯示
        }
    }

    async function triggerScraper(): Promise<void> {
        loadingTrigger.value = true
        errorTrigger.value   = null
        try {
            const res     = await scraperApi.trigger()
            trigger.value = res.data
            _startPolling()
        } catch (err: unknown) {
            const msg = (err as { response?: { data?: { message?: string } } })?.response?.data?.message
            errorTrigger.value = msg ?? '觸發失敗，請稍後再試'
        } finally {
            loadingTrigger.value = false
        }
    }

    function _startPolling(): void {
        _stopPolling()
        const poll = async () => {
            await fetchTriggerStatus()
            const s = trigger.value?.status
            if (s === 'pending' || s === 'running') {
                _pollTimer = setTimeout(poll, 5000)
            } else {
                // 完成後重整統計與日曆
                fetchStats()
                fetchCalendar()
            }
        }
        _pollTimer = setTimeout(poll, 5000)
    }

    function _stopPolling(): void {
        if (_pollTimer !== null) {
            clearTimeout(_pollTimer)
            _pollTimer = null
        }
    }

    async function fetchAll(): Promise<void> {
        await Promise.all([fetchStats(), fetchCalendar(), fetchTriggerStatus()])
    }

    return {
        stats,
        calendarData,
        logs,
        trigger,
        loadingStats,
        loadingCalendar,
        loadingLogs,
        loadingTrigger,
        errorStats,
        errorCalendar,
        errorLogs,
        errorTrigger,
        fetchStats,
        fetchCalendar,
        fetchLogs,
        fetchTriggerStatus,
        triggerScraper,
        fetchAll,
    }
})
