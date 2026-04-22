<script setup lang="ts">
// 1. imports
import { ref }               from 'vue'
import { useProductStore }   from '@/stores/products'
import type { ProductPrice } from '@/types'

// 2. Props & Emits
const props = defineProps<{ modelValue: boolean }>()
const emit  = defineEmits<{ (e: 'update:modelValue', val: boolean): void }>()

// 3. Store
const store = useProductStore()

// 4. State
const togglingActive    = ref(false)
const togglingPriceId   = ref<number | null>(null)
const editingId         = ref<number | null>(null)
const editPrice         = ref<number>(0)
const editSeats         = ref<number>(0)
const saving            = ref(false)

// 6. Methods
function close(): void {
    emit('update:modelValue', false)
    store.clearSelected()
}

async function handleToggleActive(): Promise<void> {
    if (!store.selected) return
    togglingActive.value = true
    try {
        await store.toggleActive(store.selected.product_code)
    } finally {
        togglingActive.value = false
    }
}

async function handleTogglePriceActive(p: ProductPrice): Promise<void> {
    togglingPriceId.value = p.id
    try {
        await store.togglePriceActive(p.id)
    } finally {
        togglingPriceId.value = null
    }
}

function startEdit(p: ProductPrice): void {
    editingId.value = p.id
    editPrice.value = p.price
    editSeats.value = p.seats_available
}

function cancelEdit(): void {
    editingId.value = null
}

async function saveEdit(id: number): Promise<void> {
    saving.value = true
    try {
        await store.updatePrice(id, {
            price:           editPrice.value,
            seats_available: editSeats.value,
        })
        editingId.value = null
    } finally {
        saving.value = false
    }
}

function statusColor(p: ProductPrice): string {
    if (p.admin_override)               return 'purple'
    if (p.price_change === 'new')       return 'info'
    if (p.price_change === 'decreased') return 'success'
    if (p.price_change === 'unchanged') return 'warning'
    return 'grey'
}

function statusLabel(p: ProductPrice): string {
    if (p.admin_override)               return '手動'
    if (p.price_change === 'new')       return '新'
    if (p.price_change === 'decreased') return '降價'
    if (p.price_change === 'unchanged') return '未變'
    return ''
}
</script>

<template>
    <v-dialog
        :model-value="props.modelValue"
        max-width="860"
        scrollable
        @update:model-value="emit('update:modelValue', $event)"
        @after-leave="store.clearSelected"
    >
        <v-card v-if="store.selected">
            <!-- ── 標題列 ── -->
            <v-card-title class="d-flex align-center pa-4">
                <v-icon class="mr-2" color="primary">mdi-information-outline</v-icon>
                {{ store.selected.product_name }}
                <v-spacer />
                <v-chip
                    :color="store.selected.is_active ? 'success' : 'error'"
                    variant="tonal"
                    size="small"
                    class="mr-3"
                    :prepend-icon="store.selected.is_active ? 'mdi-check-circle' : 'mdi-close-circle'"
                >
                    {{ store.selected.is_active ? '上架中' : '已下架' }}
                </v-chip>
                <v-btn
                    :color="store.selected.is_active ? 'error' : 'success'"
                    variant="tonal"
                    size="small"
                    :loading="togglingActive"
                    class="mr-2"
                    @click="handleToggleActive"
                >
                    {{ store.selected.is_active ? '全商品下架' : '全商品上架' }}
                </v-btn>
                <v-btn icon="mdi-close" variant="text" @click="close" />
            </v-card-title>
            <v-divider />

            <!-- ── 基本資訊 ── -->
            <v-card-text>
                <v-row dense class="mb-3">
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

                <!-- ── 出發日期 / 報價表格 ── -->
                <div class="text-subtitle-2 mb-2">出發日期與報價</div>
                <v-table density="compact">
                    <thead>
                        <tr>
                            <th>出發日期</th>
                            <th>價格 (TWD)</th>
                            <th>座位數</th>
                            <th>狀態</th>
                            <th>資料來源</th>
                            <th class="text-center">上下架</th>
                            <th class="text-center">調整</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="p in store.selected.prices"
                            :key="p.id"
                            :class="{ 'opacity-40': p.deleted_at }"
                        >
                            <!-- 出發日期 -->
                            <td>
                                <span :class="{ 'text-decoration-line-through': p.deleted_at }">
                                    {{ p.go_date }}
                                </span>
                            </td>

                            <!-- 價格 -->
                            <td style="min-width:160px">
                                <template v-if="editingId === p.id">
                                    <v-text-field
                                        v-model.number="editPrice"
                                        type="number"
                                        min="1"
                                        density="compact"
                                        variant="outlined"
                                        hide-details
                                        style="width:110px"
                                    />
                                </template>
                                <template v-else>
                                    <span class="font-weight-bold">
                                        NT$ {{ p.price.toLocaleString() }}
                                    </span>
                                    <span
                                        v-if="p.price_change === 'decreased' && p.previous_price"
                                        class="ml-1 text-caption text-medium-emphasis text-decoration-line-through"
                                    >{{ p.previous_price.toLocaleString() }}</span>
                                </template>
                            </td>

                            <!-- 座位數 -->
                            <td style="min-width:100px">
                                <template v-if="editingId === p.id">
                                    <v-text-field
                                        v-model.number="editSeats"
                                        type="number"
                                        min="0"
                                        density="compact"
                                        variant="outlined"
                                        hide-details
                                        style="width:80px"
                                    />
                                </template>
                                <template v-else>
                                    {{ p.seats_available }}
                                </template>
                            </td>

                            <!-- 狀態 chip -->
                            <td>
                                <v-chip
                                    v-if="p.deleted_at"
                                    size="x-small"
                                    color="error"
                                    variant="tonal"
                                >下架</v-chip>
                                <v-chip
                                    v-else-if="p.price_change || p.admin_override"
                                    size="x-small"
                                    :color="statusColor(p)"
                                    variant="tonal"
                                >{{ statusLabel(p) }}</v-chip>
                            </td>

                            <!-- 資料來源 -->
                            <td>
                                <code class="text-caption">{{ p.source_table }}</code>
                            </td>

                            <!-- 上下架按鈕 -->
                            <td class="text-center">
                                <v-btn
                                    size="x-small"
                                    :color="p.deleted_at ? 'success' : 'error'"
                                    variant="tonal"
                                    :loading="togglingPriceId === p.id"
                                    :icon="p.deleted_at ? 'mdi-eye' : 'mdi-eye-off'"
                                    @click="handleTogglePriceActive(p)"
                                />
                            </td>

                            <!-- 編輯按鈕 -->
                            <td class="text-center" style="white-space:nowrap">
                                <template v-if="editingId === p.id">
                                    <v-btn
                                        icon="mdi-check"
                                        size="x-small"
                                        color="success"
                                        variant="text"
                                        :loading="saving"
                                        @click="saveEdit(p.id)"
                                    />
                                    <v-btn
                                        icon="mdi-close"
                                        size="x-small"
                                        variant="text"
                                        @click="cancelEdit"
                                    />
                                </template>
                                <template v-else>
                                    <v-btn
                                        icon="mdi-pencil"
                                        size="x-small"
                                        variant="text"
                                        color="primary"
                                        :disabled="!!p.deleted_at"
                                        @click="startEdit(p)"
                                    />
                                </template>
                            </td>
                        </tr>
                        <tr v-if="!store.selected.prices?.length">
                            <td colspan="7" class="text-center text-medium-emphasis">
                                暫無價格資料
                            </td>
                        </tr>
                    </tbody>
                </v-table>
            </v-card-text>
        </v-card>
    </v-dialog>
</template>
