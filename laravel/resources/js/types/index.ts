// ============================================================
// Travel System — 共用型別定義
// ============================================================

// ── API 通用回應包裝 ─────────────────────────────────────────
export interface ApiResponse<T> {
    success: boolean
    data: T
}

export interface PaginatedResponse<T> {
    data: T[]
    meta: PaginationMeta
    links?: PaginationLinks
}

export interface PaginationMeta {
    total: number
    current_page: number
    last_page: number
    per_page: number
    from: number | null
    to: number | null
}

export interface PaginationLinks {
    first: string | null
    last: string | null
    prev: string | null
    next: string | null
}

// ── 商品 ──────────────────────────────────────────────────────
export type PriceChangeStatus = 'new' | 'decreased' | 'unchanged' | null

export interface ProductPrice {
    id: number
    go_date: string
    price: number
    seats_available: number
    source_table?: string
    price_change: PriceChangeStatus
    previous_price: number | null
    admin_override: boolean
    deleted_at: string | null
}

export interface Product {
    id: number
    product_code: string
    product_name: string
    keyword: string
    destination: string | null
    duration_days: number | null
    airline: string | null
    is_active: boolean
    lowest_price: number | null
    admin_override: boolean
    override_note?: string | null
    prices: ProductPrice[]
}

// ── 爬蟲日誌 ─────────────────────────────────────────────────
export type CrawlerStatusValue = -1 | 0 | 1 | 2

export interface CrawlerLog {
    id: number
    run_date: string
    raw_table: string
    keyword: string
    status: number
    status_label: string
    status_color: string
    total_rows: number
    error_code: string | null
    error_message: string | null
    created_at: string
}

// ── Dashboard ─────────────────────────────────────────────────
export interface DashboardStats {
    total_products: number
    total_prices: number
    today_scraped: number
}

export interface CrawlerCalendarDay {
    date: string
    raw_table: string | null
    keyword_count: number
    total_rows: number
    status: CrawlerStatusValue
    status_label: string
}

// ── 手動爬蟲觸發 ──────────────────────────────────────────────
export type ScraperTriggerStatus = 'pending' | 'running' | 'done' | 'failed'

export interface ScraperTrigger {
    id: number
    status: ScraperTriggerStatus
    triggered_by: string
    started_at: string | null
    finished_at: string | null
    error_message: string | null
    total_rows: number
    created_at: string
}
