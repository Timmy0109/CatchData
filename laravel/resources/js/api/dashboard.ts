import axios from 'axios'
import type {
    ApiResponse,
    CrawlerCalendarDay,
    CrawlerLog,
    DashboardStats,
    TokenTrendPoint,
} from '@/types'

const BASE = '/api/v1/dashboard'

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

    /** 近 30 天 Token 趨勢 */
    tokenTrend(): Promise<ApiResponse<TokenTrendPoint[]>> {
        return axios
            .get<ApiResponse<TokenTrendPoint[]>>(`${BASE}/token-trend`)
            .then(r => r.data)
    },

    /** 最近爬蟲日誌（50 筆） */
    logs(): Promise<{ data: CrawlerLog[] }> {
        return axios.get<{ data: CrawlerLog[] }>(`${BASE}/logs`).then(r => r.data)
    },
}
