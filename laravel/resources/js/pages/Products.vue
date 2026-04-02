<template>
  <div>
    <!-- ── 篩選列 ─────────────────────────────────────── -->
    <v-card class="mb-4">
      <v-card-text>
        <v-row align="center" dense>
          <v-col cols="12" md="5">
            <v-text-field v-model="search" label="搜尋商品名稱 / 關鍵字 / 目的地"
              prepend-inner-icon="mdi-magnify" variant="outlined" density="compact"
              clearable hide-details @update:model-value="debouncedFetch" />
          </v-col>
          <v-col cols="12" md="3">
            <v-select v-model="filterDest" label="目的地篩選"
              :items="destinations" item-title="text" item-value="value"
              variant="outlined" density="compact" hide-details clearable
              @update:model-value="fetchProducts" />
          </v-col>
          <v-col cols="auto">
            <v-btn color="primary" prepend-icon="mdi-refresh"
                   :loading="loading" @click="fetchProducts">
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
          {{ meta.total ?? 0 }} 筆
        </v-chip>
      </v-card-title>
      <v-divider />

      <v-data-table
        :headers="headers"
        :items="products"
        :loading="loading"
        item-value="product_code"
        hover
        @click:row="openDetail"
      >
        <!-- 商品名稱 -->
        <template #item.product_name="{ item }">
          <div class="font-weight-medium">{{ item.product_name }}</div>
          <div class="text-caption text-medium-emphasis">{{ item.product_code }}</div>
        </template>

        <!-- 目的地 + 天數 -->
        <template #item.destination="{ item }">
          <v-chip v-if="item.destination" size="small" color="accent" variant="tonal">
            {{ item.destination }}
          </v-chip>
          <span v-if="item.duration_days" class="text-caption ml-1">
            {{ item.duration_days }}天
          </span>
        </template>

        <!-- 最低報價 -->
        <template #item.lowest_price="{ item }">
          <span v-if="item.lowest_price" class="text-success font-weight-bold text-body-2">
            NT$ {{ item.lowest_price.toLocaleString() }}
          </span>
          <span v-else class="text-medium-emphasis">—</span>
        </template>

        <!-- 近期出發日 -->
        <template #item.prices="{ item }">
          <div class="d-flex flex-wrap ga-1 py-1">
            <v-chip
              v-for="p in item.prices.slice(0, 4)" :key="p.go_date"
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

        <!-- 管理者覆蓋標記 -->
        <template #item.admin_override="{ item }">
          <v-icon v-if="item.admin_override" color="warning" size="18">
            mdi-pencil-circle
          </v-icon>
        </template>

        <!-- 操作 -->
        <template #item.actions="{ item }">
          <v-btn icon="mdi-eye" size="small" variant="text" color="primary"
                 @click.stop="openDetail(null, { item })" />
        </template>
      </v-data-table>

      <!-- 分頁 -->
      <v-divider />
      <div class="d-flex justify-end pa-3">
        <v-pagination v-model="page" :length="meta.last_page ?? 1"
                      rounded density="compact" @update:model-value="fetchProducts" />
      </div>
    </v-card>

    <!-- ── 商品詳情 Dialog ────────────────────────────── -->
    <v-dialog v-model="dialog" max-width="720" scrollable>
      <v-card v-if="selected">
        <v-card-title class="d-flex align-center pa-4">
          <v-icon class="mr-2" color="primary">mdi-information-outline</v-icon>
          {{ selected.product_name }}
          <v-spacer />
          <v-btn icon="mdi-close" variant="text" @click="dialog = false" />
        </v-card-title>
        <v-divider />
        <v-card-text>
          <v-row dense class="mb-2">
            <v-col cols="6">
              <div class="text-caption text-medium-emphasis">商品代碼</div>
              <div class="font-weight-bold">{{ selected.product_code }}</div>
            </v-col>
            <v-col cols="6">
              <div class="text-caption text-medium-emphasis">目的地</div>
              <div>{{ selected.destination ?? '—' }}</div>
            </v-col>
            <v-col cols="6">
              <div class="text-caption text-medium-emphasis">航空公司</div>
              <div>{{ selected.airline ?? '—' }}</div>
            </v-col>
            <v-col cols="6">
              <div class="text-caption text-medium-emphasis">天數</div>
              <div>{{ selected.duration_days ? selected.duration_days + ' 天' : '—' }}</div>
            </v-col>
          </v-row>

          <div class="text-subtitle-2 mb-2">近期出發日期與報價</div>
          <v-table density="compact">
            <thead>
              <tr>
                <th>出發日期</th><th>價格 (TWD)</th><th>剩餘座位</th><th>資料來源</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="p in selected.prices" :key="p.go_date">
                <td>{{ p.go_date }}</td>
                <td class="text-success font-weight-bold">NT$ {{ p.price.toLocaleString() }}</td>
                <td>{{ p.seats_available }}</td>
                <td><code class="text-caption">{{ p.source_table }}</code></td>
              </tr>
              <tr v-if="!selected.prices?.length">
                <td colspan="4" class="text-center text-medium-emphasis">暫無價格資料</td>
              </tr>
            </tbody>
          </v-table>
        </v-card-text>
      </v-card>
    </v-dialog>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'

const products     = ref([])
const meta         = ref({})
const destinations = ref([{ text: '全部', value: '' }])
const loading      = ref(false)
const search       = ref('')
const filterDest   = ref('')
const page         = ref(1)
const dialog       = ref(false)
const selected     = ref(null)

let debounceTimer = null
const debouncedFetch = () => {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => { page.value = 1; fetchProducts() }, 400)
}

const headers = [
  { title: '商品名稱',   key: 'product_name',  sortable: false },
  { title: '目的地',     key: 'destination',   sortable: false },
  { title: '最低報價',   key: 'lowest_price',  sortable: false },
  { title: '近期出發日', key: 'prices',        sortable: false },
  { title: '覆蓋',       key: 'admin_override',sortable: false, align: 'center' },
  { title: '',           key: 'actions',       sortable: false, align: 'end' },
]

const priceColor = (price, lowest) => {
  if (!lowest) return 'grey'
  const ratio = price / lowest
  if (ratio <= 1.05) return 'success'
  if (ratio <= 1.15) return 'warning'
  return 'error'
}

async function fetchProducts() {
  loading.value = true
  try {
    const params = { page: page.value }
    if (search.value)     params.search      = search.value
    if (filterDest.value) params.destination = filterDest.value
    const { data } = await axios.get('/api/v1/products', { params })
    products.value = data.data
    meta.value     = data.meta
  } finally {
    loading.value = false
  }
}

async function fetchDestinations() {
  const { data } = await axios.get('/api/v1/products/destinations')
  destinations.value = [
    { title: '全部', value: '' },
    ...data.data.map(d => ({ title: d, value: d })),
  ]
}

async function openDetail(event, { item }) {
  const { data } = await axios.get(`/api/v1/products/${item.product_code}`)
  selected.value = data.data
  dialog.value   = true
}

onMounted(() => {
  fetchProducts()
  fetchDestinations()
})
</script>
