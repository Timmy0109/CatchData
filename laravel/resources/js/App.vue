<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'

interface NavItem {
    title: string
    icon: string
    to: string
}

const drawer = ref(true)
const rail   = ref(false)
const route  = useRoute()

const navItems: NavItem[] = [
    { title: '監控面板', icon: 'mdi-view-dashboard',   to: '/' },
    { title: '商品管理', icon: 'mdi-package-variant',  to: '/products' },
    { title: '爬蟲日誌', icon: 'mdi-text-box-outline', to: '/logs' },
]

const currentPageTitle = computed<string>(() =>
    navItems.find(i => i.to === route.path)?.title ?? 'Travel System',
)
</script>

<template>
    <v-app>
        <!-- ── 側邊導覽 ──────────────────────────────────── -->
        <v-navigation-drawer v-model="drawer" :rail="rail" permanent color="primary">
            <v-list-item
                prepend-icon="mdi-airplane"
                title="Travel System"
                nav
                class="py-4"
            >
                <template #append>
                    <v-btn
                        :icon="rail ? 'mdi-chevron-right' : 'mdi-chevron-left'"
                        variant="text"
                        color="white"
                        @click="rail = !rail"
                    />
                </template>
            </v-list-item>

            <v-divider />

            <v-list density="compact" nav color="white">
                <v-list-item
                    v-for="item in navItems"
                    :key="item.to"
                    :prepend-icon="item.icon"
                    :title="item.title"
                    :to="item.to"
                    active-color="white"
                    rounded="lg"
                />
            </v-list>
        </v-navigation-drawer>

        <!-- ── 頂部工具列 ─────────────────────────────────── -->
        <v-app-bar elevation="0" border="b">
            <v-app-bar-title>
                <span class="text-subtitle-1 font-weight-bold">{{ currentPageTitle }}</span>
            </v-app-bar-title>
            <template #append>
                <v-chip
                    color="success"
                    size="small"
                    class="mr-3"
                    prepend-icon="mdi-circle"
                >
                    系統運行中
                </v-chip>
            </template>
        </v-app-bar>

        <!-- ── 主內容區 ───────────────────────────────────── -->
        <v-main>
            <v-container fluid class="pa-6">
                <router-view />
            </v-container>
        </v-main>
    </v-app>
</template>
