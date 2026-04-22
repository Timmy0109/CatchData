import { defineStore } from 'pinia'
import { ref } from 'vue'
import { productsApi, type ProductListParams } from '@/api/products'

type DateParams = Pick<ProductListParams, 'go_date' | 'go_date_end'>
import type { PaginationMeta, Product } from '@/types'

export const useProductStore = defineStore('products', () => {
    // ── State ──────────────────────────────────────────────
    const products     = ref<Product[]>([])
    const destinations = ref<string[]>([])
    const selected     = ref<Product | null>(null)
    const meta         = ref<PaginationMeta>({
        total: 0,
        current_page: 1,
        last_page: 1,
        per_page: 20,
        from: null,
        to: null,
    })

    const loading        = ref(false)
    const loadingDetail  = ref(false)
    const error          = ref<string | null>(null)

    // ── Actions ────────────────────────────────────────────
    async function fetchProducts(params: ProductListParams = {}): Promise<void> {
        loading.value = true
        error.value   = null
        try {
            const res      = await productsApi.list(params)
            products.value = res.data
            meta.value     = res.meta
        } catch {
            error.value = '商品載入失敗，請稍後再試'
        } finally {
            loading.value = false
        }
    }

    async function fetchDestinations(): Promise<void> {
        try {
            const res          = await productsApi.destinations()
            destinations.value = res.data
        } catch {
            // 目的地載入失敗不顯示全頁錯誤，靜默處理
        }
    }

    async function fetchDetail(code: string, dateParams?: DateParams): Promise<void> {
        loadingDetail.value = true
        try {
            const res      = await productsApi.show(code, dateParams)
            selected.value = res.data
        } finally {
            loadingDetail.value = false
        }
    }

    async function overrideProduct(
        code: string,
        payload: { is_active?: boolean; override_note: string },
    ): Promise<void> {
        await productsApi.override(code, payload)
        // 覆蓋成功後重新拉取清單（保持當前頁/篩選條件由 Page 元件處理）
    }

    function clearSelected(): void {
        selected.value = null
    }

    return {
        products,
        destinations,
        selected,
        meta,
        loading,
        loadingDetail,
        error,
        fetchProducts,
        fetchDestinations,
        fetchDetail,
        overrideProduct,
        clearSelected,
    }
})
