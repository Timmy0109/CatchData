<script setup lang="ts">
// 1. imports
import { useProductStore }    from '@/stores/products'
import type { ProductPrice }  from '@/types'

// 2. Props & Emits
const props = defineProps<{ modelValue: boolean }>()
const emit  = defineEmits<{ (e: 'update:modelValue', val: boolean): void }>()

// 3. Store
const store = useProductStore()

// 6. Methods
function close(): void {
    emit('update:modelValue', false)
    store.clearSelected()
}

function priceChangeColor(p: ProductPrice): string {
    if (p.price_change === 'new')       return 'info'
    if (p.price_change === 'decreased') return 'success'
    if (p.price_change === 'unchanged') return 'warning'
    return 'grey'
}

function priceChangeLabel(p: ProductPrice): string {
    if (p.price_change === 'new')       return '新'
    if (p.price_change === 'decreased') return '降價'
    if (p.price_change === 'unchanged') return '未變'
    return ''
}
</script>

<template>
    <v-dialog
        :model-value="props.modelValue"
        max-width="720"
        scrollable
        @update:model-value="emit('update:modelValue', $event)"
        @after-leave="store.clearSelected"
    >
        <v-card v-if="store.selected">
            <v-card-title class="d-flex align-center pa-4">
                <v-icon class="mr-2" color="primary">mdi-information-outline</v-icon>
                {{ store.selected.product_name }}
                <v-spacer />
                <v-btn icon="mdi-close" variant="text" @click="close" />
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
                            <th>狀態</th>
                            <th>剩餘座位</th>
                            <th>資料來源</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="p in store.selected.prices" :key="p.go_date">
                            <td>{{ p.go_date }}</td>
                            <td>
                                <span class="font-weight-bold">
                                    NT$ {{ p.price.toLocaleString() }}
                                </span>
                                <span
                                    v-if="p.price_change === 'decreased' && p.previous_price"
                                    class="ml-1 text-caption text-medium-emphasis text-decoration-line-through"
                                >
                                    {{ p.previous_price.toLocaleString() }}
                                </span>
                            </td>
                            <td>
                                <v-chip
                                    v-if="p.price_change"
                                    size="x-small"
                                    :color="priceChangeColor(p)"
                                    variant="tonal"
                                >
                                    {{ priceChangeLabel(p) }}
                                </v-chip>
                            </td>
                            <td>{{ p.seats_available }}</td>
                            <td>
                                <code class="text-caption">{{ p.source_table }}</code>
                            </td>
                        </tr>
                        <tr v-if="!store.selected.prices?.length">
                            <td colspan="5" class="text-center text-medium-emphasis">
                                暫無價格資料
                            </td>
                        </tr>
                    </tbody>
                </v-table>
            </v-card-text>
        </v-card>
    </v-dialog>
</template>
