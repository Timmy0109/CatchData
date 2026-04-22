import axios from 'axios'
import type { ApiResponse, PaginatedResponse, Product, ProductPrice } from '@/types'

const BASE       = '/api/v1/products'
const PRICE_BASE = '/api/v1/product-prices'

export interface ProductListParams {
    page?: number
    search?: string
    destination?: string
    go_date?: string
    go_date_end?: string
}

export const productsApi = {
    /** 商品分頁列表 */
    list(params: ProductListParams = {}): Promise<PaginatedResponse<Product>> {
        return axios.get<PaginatedResponse<Product>>(BASE, { params }).then(r => r.data)
    },

    /** 取得所有目的地 */
    destinations(): Promise<ApiResponse<string[]>> {
        return axios
            .get<ApiResponse<string[]>>(`${BASE}/destinations`)
            .then(r => r.data)
    },

    /** 商品詳情（可傳入日期範圍，只取該範圍內的報價） */
    show(code: string, params?: Pick<ProductListParams, 'go_date' | 'go_date_end'>): Promise<{ data: Product }> {
        return axios.get<{ data: Product }>(`${BASE}/${code}`, { params }).then(r => r.data)
    },

    /** 切換上下架狀態 */
    toggleActive(code: string): Promise<ApiResponse<{ is_active: boolean }>> {
        return axios
            .patch<ApiResponse<{ is_active: boolean }>>(`${BASE}/${code}/active`)
            .then(r => r.data)
    },

    /** 管理者覆蓋 */
    override(
        code: string,
        payload: { is_active?: boolean; override_note: string },
    ): Promise<ApiResponse<null>> {
        return axios
            .patch<ApiResponse<null>>(`${BASE}/${code}/override`, payload)
            .then(r => r.data)
    },
}

export const productPricesApi = {
    /** 管理者調整單筆報價（price / seats_available） */
    update(
        id: number,
        payload: { price?: number; seats_available?: number },
    ): Promise<{ data: ProductPrice }> {
        return axios
            .patch<{ data: ProductPrice }>(`${PRICE_BASE}/${id}`, payload)
            .then(r => r.data)
    },

    /** 切換單筆報價上下架（SoftDelete / Restore） */
    toggleActive(id: number): Promise<{ data: ProductPrice }> {
        return axios
            .patch<{ data: ProductPrice }>(`${PRICE_BASE}/${id}/active`)
            .then(r => r.data)
    },
}
