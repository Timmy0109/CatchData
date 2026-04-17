<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useProductStore } from '@/stores/products'
import type { Product } from '@/types'

const store = useProductStore()

// ── 篩選狀態 ──────────────────────────────────────────────
const search      = ref('')
const filterDest  = ref('')
const filterFrom  = ref('')
const filterTo    = ref('')
const page        = ref(1)
const dialog      = ref(false)

let debounceTimer: ReturnType<typeof setTimeout> | null = null

function debouncedFetch(): void {
    if (debounceTimer) clearTimeout(debounceTimer)
    debounceTimer = setTimeout(() => {
        page.value = 1
        fetchWithFilters()
    }, 400)
}

function fetchWithFilters(): void {
    store.fetchProducts({
        page:        page.value,
        search:      search.value || undefined,
        destination: filterDest.value || undefined,
        go_date:     filterFrom.value || undefined,
        go_date_end: filterTo.value || undefined,
    })
}

// ── 表格欄位 ──────────────────────────────────────────────
const headers = [
    { title: '商品名稱',   key: 'product_name',  sortable: false },
    { title: '目的地',     key: 'destination',   sortable: false },
    { title: '最低報價',   key: 'lowest_price',  sortable: false },
    { title: '近期出發日', key: 'prices',        sortable: false },
    { title: '覆蓋',       key: 'admin_override', sortable: false, align: 'center' as const },
    { title: '',           key: 'actions',       sortable: false, align: 'end' as const },
]

// ── 目的地選單 ────────────────────────────────────────────
const destinationItems = computed(() => [
    { title: '全部', value: '' },
    ...store.destinations.map(d => ({ title: d, value: d })),
])

// ── 報價顏色 ──────────────────────────────────────────────
function priceColor(price: number, lowest: number | null): string {
    if (!lowest) return 'grey'
    const ratio = price / lowest
    if (ratio <= 1.05) return 'success'
    if (ratio <= 1.15) return 'warning'
    return 'error'
}

// ── 詳情 Dialog ───────────────────────────────────────────
async function openDetail(_event: unknown, { item }: { item: Product }): Promise<void> {
    await store.fetchDetail(item.product_code)
    dialog.value = true
}

function closeDialog(): void {
    dialog.value = false
    store.clearSelected()
}

onMounted(() => {
    fetchWithFilters()
    store.fetchDestinations()
})
</script>

<template>
    <div>
        <!-- ── 篩選列 ─────────────────────────────────────── -->
        <v-card class="mb-4">
            <v-card-text>
                <v-row align="center" dense>
                    <v-col cols="12" md="5">
                        <v-text-field
                            v-model="search"
                            label="搜尋商品名稱 / 關鍵字 / 目的地"
                            prepend-inner-icon="mdi-magnify"
                            variant="outlined"
                            density="compact"
                            clearable
                            hide-details
                            @update:model-value="debouncedFetch"
                        />
                    </v-col>
                    <v-col cols="12" md="3">
                        <v-select
                            v-model="filterDest"
                            label="目的地篩選"
                            :items="destinationItems"
                            item-title="title"
                            item-value="value"
                            variant="outlined"
                            density="compact"
                            hide-details
                            clearable
                            @update:model-value="fetchWithFilters"
                        />
                    </v-col>
                    <v-col cols="12" md="2">
                        <v-text-field
                            v-model="filterFrom"
                            label="出發日(起)"
                            type="date"
                            variant="outlined"
                            density="compact"
                            hide-details
                            clearable
                            @update:model-value="fetchWithFilters"
                        />
                    </v-col>
                    <v-col cols="12" md="2">
                        <v-text-field
                            v-model="filterTo"
                            label="出發日(迄)"
                            type="date"
                            variant="outlined"
                            density="compact"
                            hide-details
                            clearable
                            @update:model-value="fetchWithFilters"
                        />
                    </v-col>
                    <v-col cols="auto">
                        <v-btn
                            color="primary"
                            prepend-icon="mdi-refresh"
                            :loading="store.loading"
                            @click="fetchWithFilters"
                        >
                            重新載入
                        </v-btn>
                    </v-col>
                </v-row>
            </v-card-text>
        </v-card>

        <!-- ── 商品資料表 ──────────────────────────────────── -->
        <v-card>
            <v-card-title class="pa-4">
                <v-icon class="mr-2" color="primary">mdi-package-variant</v-icon>
                商品列表
                <v-chip class="ml-2" size="small" color="primary" variant="tonal">
                    {{ store.meta.total }} 筆
                </v-chip>
            </v-card-title>
            <v-divider />

            <v-data-table
                :headers="headers"
                :items="store.products"
                :loading="store.loading"
                item-value="product_code"
                hover
                @click:row="openDetail"
            >
                <template #item.product_name="{ item }">
                    <div class="font-weight-medium">{{ item.product_name }}</div>
                    <div class="text-caption text-medium-emphasis">{{ item.product_code }}</div>
                </template>

                <template #item.destination="{ item }">
                    <v-chip v-if="item.destination" size="small" color="accent" variant="tonal">
                        {{ item.destination }}
                    </v-chip>
                    <span v-if="item.duration_days" class="text-caption ml-1">
                        {{ item.duration_days }}天
                    </span>
                </template>

                <template #item.lowest_price="{ item }">
                    <span
                        v-if="item.lowest_price"
                        class="text-success font-weight-bold text-body-2"
                    >
                        NT$ {{ item.lowest_price.toLocaleString() }}
                    </span>
                    <span v-else class="text-medium-emphasis">—</span>
                </template>

                <template #item.prices="{ item }">
                    <div class="d-flex flex-wrap ga-1 py-1">
                        <v-chip
                            v-for="p in item.prices.slice(0, 4)"
                            :key="p.go_date"
                            size="x-small"
                            :color="priceColor(p.price, item.lowest_price)"
                            variant="tonal"
                        >
                            {{ p.go_date.slice(5) }} ・ {{ p.price.toLocaleString() }}
                        </v-chip>
                        <v-chip v-if="item.prices.length > 4" size="x-small" variant="outlined">
                            +{{ item.prices.length - 4 }}
                        </v-chip>
                    </div>
                </template>

                <template #item.admin_override="{ item }">
                    <v-icon v-if="item.admin_override" color="warning" size="18">
                        mdi-pencil-circle
                    </v-icon>
                </template>

                <template #item.actions="{ item }">
                    <v-btn
                        icon="mdi-eye"
                        size="small"
                        variant="text"
                        color="primary"
                        @click.stop="openDetail(null, { item })"
                    />
                </template>
            </v-data-table>

            <v-divider />
            <div class="d-flex justify-end pa-3">
                <v-pagination
                    v-model="page"
                    :length="store.meta.last_page"
                    rounded
                    density="compact"
                    @update:model-value="fetchWithFilters"
                />
            </div>
        </v-card>

        <!-- ── 商品詳情 Dialog ────────────────────────────── -->
        <v-dialog v-model="dialog" max-width="720" scrollable @after-leave="closeDialog">
            <v-card v-if="store.selected">
                <v-card-title class="d-flex align-center pa-4">
                    <v-icon class="mr-2" color="primary">mdi-information-outline</v-icon>
                    {{ store.selected.product_name }}
                    <v-spacer />
                    <v-btn icon="mdi-close" variant="text" @click="dialog = false" />
                </v-card-title>
                <v-divider />
                <v-card-text>
                    <v-row dense class="mb-2">
                        <v-col cols="6">
                            <div class="text-caption text-medium-emphasis">商品代碼</div>
                            <div class="font-weight-bold">{{ store.selected.product_code }}</div>
                        </v-col>
                        <v-col cols="6">
                            <div class="text-caption text-medium-emphasis">目的地</div>
                            <div>{{ store.selected.destination ?? '—' }}</div>
                        </v-col>
                        <v-col cols="6">
                            <div class="text-caption text-medium-emphasis">航空公司</div>
                            <div>{{ store.selected.airline ?? '—' }}</div>
                        </v-col>
                        <v-col cols="6">
                            <div class="text-caption text-medium-emphasis">天數</div>
                            <div>
                                {{ store.selected.duration_days
                                    ? store.selected.duration_days + ' 天'
                                    : '—' }}
                            </div>
                        </v-col>
                    </v-row>

                    <div class="text-subtitle-2 mb-2">近期出發日期與報價</div>
                    <v-table density="compact">
                        <thead>
                            <tr>
                                <th>出發日期</th>
                                <th>價格 (TWD)</th>
                                <th>剩餘座位</th>
                                <th>資料來源</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="p in store.selected.prices" :key="p.go_date">
                                <td>{{ p.go_date }}</td>
                                <td class="text-success font-weight-bold">
                                    NT$ {{ p.price.toLocaleString() }}
                                </td>
                                <td>{{ p.seats_available }}</td>
                                <td>
                                    <code class="text-caption">{{ p.source_table }}</code>
                                </td>
                            </tr>
                            <tr v-if="!store.selected.prices?.length">
                                <td colspan="4" class="text-center text-medium-emphasis">
                                    暫無價格資料
                                </td>
                            </tr>
                        </tbody>
                    </v-table>
                </v-card-text>
            </v-card>
        </v-dialog>
    </div>
</template>
