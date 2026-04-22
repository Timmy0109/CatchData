import { defineStore } from 'pinia'
import { ref } from 'vue'
import { productsApi, productPricesApi, type ProductListParams } from '@/api/products'
import type { PaginationMeta, Product } from '@/types'

type DateParams = Pick<ProductListParams, 'go_date' | 'go_date_end'>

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

    async function toggleActive(code: string): Promise<void> {
        const res = await productsApi.toggleActive(code)
        // 同步更新列表中對應商品的 is_active
        const target = products.value.find(p => p.product_code === code)
        if (target) target.is_active = res.data.is_active
        if (selected.value?.product_code === code) selected.value.is_active = res.data.is_active
    }

    async function updatePrice(
        id: number,
        payload: { price?: number; seats_available?: number },
    ): Promise<void> {
        const res = await productPricesApi.update(id, payload)
        if (selected.value) {
            const idx = selected.value.prices.findIndex(p => p.id === id)
            if (idx !== -1) selected.value.prices[idx] = res.data
        }
    }

    async function togglePriceActive(id: number): Promise<void> {
        const res = await productPricesApi.toggleActive(id)
        if (selected.value) {
            const idx = selected.value.prices.findIndex(p => p.id === id)
            if (idx !== -1) selected.value.prices[idx] = res.data
        }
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
        toggleActive,
        updatePrice,
        togglePriceActive,
        overrideProduct,
        clearSelected,
    }
})
