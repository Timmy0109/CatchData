import axios from 'axios'
import type {
    ApiResponse,
    CrawlerCalendarDay,
    CrawlerLog,
    DashboardStats,
    ScraperTrigger,
} from '@/types'

const BASE = '/api/v1/dashboard'
const SCRAPER_BASE = '/api/v1/scraper'

export const dashboardApi = {
    /** 首頁統計卡片 */
    stats(): Promise<ApiResponse<DashboardStats>> {
        return axios.get<ApiResponse<DashboardStats>>(`${BASE}/stats`).then(r => r.data)
    },

    /** 近 14 天爬蟲日曆格 */
    crawlerCalendar(): Promise<ApiResponse<CrawlerCalendarDay[]>> {
        return axios
            .get<ApiResponse<CrawlerCalendarDay[]>>(`${BASE}/crawler-calendar`)
            .then(r => r.data)
    },

    /** 最近爬蟲日誌（50 筆） */
    logs(): Promise<{ data: CrawlerLog[] }> {
        return axios.get<{ data: CrawlerLog[] }>(`${BASE}/logs`).then(r => r.data)
    },
}

export const scraperApi = {
    /** 手動觸發爬蟲 */
    trigger(): Promise<ApiResponse<ScraperTrigger>> {
        return axios.post<ApiResponse<ScraperTrigger>>(`${SCRAPER_BASE}/trigger`).then(r => r.data)
    },

    /** 查詢最新觸發狀態 */
    status(): Promise<ApiResponse<ScraperTrigger | null>> {
        return axios
            .get<ApiResponse<ScraperTrigger | null>>(`${SCRAPER_BASE}/status`)
            .then(r => r.data)
    },
}
