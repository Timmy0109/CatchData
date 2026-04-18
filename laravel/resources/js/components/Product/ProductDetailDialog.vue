<script setup lang="ts">
// 1. imports
import { useProductStore } from '@/stores/products'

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
</template>
