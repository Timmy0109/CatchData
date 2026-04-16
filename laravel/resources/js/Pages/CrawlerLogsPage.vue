<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useDashboardStore } from '@/stores/dashboard'

const store = useDashboardStore()

const filterStatus = ref<string>('-1')

const headers = [
    { title: '執行日期', key: 'run_date',      sortable: true },
    { title: '暫存表',   key: 'raw_table',     sortable: false },
    { title: '關鍵字',   key: 'keyword',       sortable: false },
    { title: '狀態',     key: 'status_label',  sortable: false, align: 'center' as const },
    { title: '爬取筆數', key: 'total_rows',    sortable: true },
    { title: 'Token',    key: 'token_used',    sortable: true },
    { title: '錯誤',     key: 'error_message', sortable: false, align: 'center' as const },
    { title: '執行時間', key: 'created_at',    sortable: true },
]

const filteredLogs = computed(() => {
    if (filterStatus.value === '-1') return store.logs
    return store.logs.filter(l => String(l.status) === filterStatus.value)
})

function truncate(str: string | null | undefined, n: number): string {
    if (!str) return ''
    return str.length > n ? str.slice(0, n) + '…' : str
}

onMounted(() => store.fetchLogs())
</script>

<template>
    <div>
        <v-card>
            <v-card-title class="d-flex align-center pa-4">
                <v-icon class="mr-2" color="primary">mdi-text-box-outline</v-icon>
                爬蟲執行日誌
                <v-spacer />
                <v-btn
                    prepend-icon="mdi-refresh"
                    variant="outlined"
                    size="small"
                    :loading="store.loadingLogs"
                    @click="store.fetchLogs()"
                >
                    重新整理
                </v-btn>
            </v-card-title>
            <v-divider />

            <!-- 狀態篩選 -->
            <v-card-text class="pb-0">
                <v-chip-group v-model="filterStatus" mandatory>
                    <v-chip value="-1" filter>全部</v-chip>
                    <v-chip value="1"  filter color="success">成功</v-chip>
                    <v-chip value="2"  filter color="error">失敗</v-chip>
                    <v-chip value="0"  filter color="warning">執行中</v-chip>
                </v-chip-group>
            </v-card-text>

            <v-data-table
                :headers="headers"
                :items="filteredLogs"
                :loading="store.loadingLogs"
                density="compact"
                hover
            >
                <template #item.status_label="{ item }">
                    <v-chip :color="item.status_color" size="small" variant="tonal">
                        {{ item.status_label }}
                    </v-chip>
                </template>

                <template #item.keyword="{ item }">
                    <v-tooltip :text="item.keyword" location="top">
                        <template #activator="{ props }">
                            <span v-bind="props">{{ truncate(item.keyword, 22) }}</span>
                        </template>
                    </v-tooltip>
                </template>

                <template #item.raw_table="{ item }">
                    <code class="text-caption">{{ item.raw_table }}</code>
                </template>

                <template #item.token_used="{ item }">
                    <span :class="item.token_used > 5000 ? 'text-warning font-weight-bold' : ''">
                        {{ item.token_used.toLocaleString() }}
                    </span>
                </template>

                <template #item.error_message="{ item }">
                    <v-tooltip
                        v-if="item.error_message"
                        :text="item.error_message"
                        location="top"
                    >
                        <template #activator="{ props }">
                            <v-icon v-bind="props" color="error" size="18">
                                mdi-alert-circle-outline
                            </v-icon>
                        </template>
                    </v-tooltip>
                </template>
            </v-data-table>
        </v-card>
    </div>
</template>
