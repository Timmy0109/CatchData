import axios from 'axios'
import type { ApiResponse, PaginatedResponse, Product } from '@/types'

const BASE = '/api/v1/products'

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
