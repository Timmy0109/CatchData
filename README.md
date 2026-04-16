# Travel System — 旅遊產品監測管理系統

旅遊產品報價監控平台，以 Python 爬蟲自動蒐集旅遊行程資料，透過 Laravel 後端 API 提供資料存取，Vue 3 前端呈現即時監控儀表板。

## 技術棧

| 層級 | 技術 |
|------|------|
| 前端 | Vue 3 + TypeScript + Vuetify 3 + Pinia + Vite |
| 後端 | Laravel 11 + PHP 8.3 + PostgreSQL 17 |
| 快取/Queue | Redis 7 |
| 自動化 | Python 3.11 + Playwright（Cron 排程） |
| 基礎設施 | Docker Compose + Nginx |

---

## 環境需求

- Docker Desktop 24+
- Docker Compose v2.20+
- Git

> 不需要在本機安裝 PHP、Python 或 Node.js，所有執行環境均由 Docker 提供。

---

## 快速啟動（首次）

### 1. 複製專案並設定環境變數

```bash
git clone <repo-url>
cd catchData

# 從範本建立 .env（根目錄）
cp .env.example .env
```

編輯 `.env`，填入以下必填欄位：

```dotenv
DB_PASSWORD=your_strong_password_here    # PostgreSQL 密碼
REDIS_PASSWORD=your_redis_password_here  # Redis 密碼
GEMINI_API_KEY=your_gemini_api_key_here  # Google Gemini AI Key
```

> `.env` 已列入 `.gitignore`，絕對不要提交到版本控制。

### 2. 一鍵初始化

```bash
make setup
```

此指令會依序執行：
1. 建置 PHP Docker 映像（含 Composer、Node.js）
2. 啟動 PostgreSQL 與 Redis，等待健康檢查通過
3. 安裝 Laravel 11 框架到 `laravel/` 目錄
4. 自動設定 `laravel/.env`（DB / Redis 連線）
5. 產生 `APP_KEY`
6. 執行 `npm install` + `vite build`（前端建置）
7. 啟動所有容器

### 3. 執行資料庫 Migration

```bash
make migrate
```

### 4. 觸發第一次爬蟲

```bash
make scraper-now
```

### 5. 開啟瀏覽器

```
http://localhost
```

---

## 日常開發指令

### 容器管理

```bash
make up          # 背景啟動所有服務
make down        # 停止並移除容器
make restart     # 重啟所有服務
make build       # 重新建置所有 Docker 映像（更新 Dockerfile 後使用）
```

### 監控 Log

```bash
make logs           # 所有容器 log（即時串流）
make logs-php       # PHP-FPM log
make logs-nginx     # Nginx log
make logs-scraper   # Python 爬蟲 log
```

### 進入容器

```bash
make shell-php        # PHP 容器（可執行 artisan / composer）
make shell-python     # Python 爬蟲容器
make shell-postgres   # PostgreSQL psql 互動介面
```

### Laravel 指令

```bash
make migrate              # 執行 Migration
make fresh                # 重置 DB 並重跑 Migration + Seeder
make seed                 # 執行 Seeder

make artisan CMD=tinker   # 執行任意 artisan 指令
make composer CMD=install # 執行任意 composer 指令
```

### 資料庫備份與還原

```bash
make pg-dump                      # 備份到 backup_YYYYMMDD_HHMMSS.sql
make pg-restore FILE=backup.sql   # 從備份還原
```

---

## 前端開發模式（Hot Reload）

在本機啟動 Vite 開發伺服器：

```bash
cd laravel
npm install
npm run dev
```

> 需先 `make up` 確保後端容器運行中。

---

## 專案結構

```
catchData/
├── docker/
│   ├── nginx/          # Nginx 設定與 Dockerfile
│   ├── php/            # PHP-FPM 8.3 Dockerfile
│   └── postgres/       # PostgreSQL 初始化 SQL
├── laravel/            # Laravel 11 後端 + Vue 3 前端
│   ├── app/
│   │   ├── Enums/          # PHP 8.1 Enum（CrawlerStatus, UserRole）
│   │   ├── Http/
│   │   │   ├── Controllers/Api/  # 薄層 Controller，只調用 Service
│   │   │   ├── Requests/Api/     # FormRequest 輸入驗證
│   │   │   └── Resources/        # JsonResource API 輸出格式
│   │   ├── Models/         # Eloquent Model（Product, ProductPrice, CrawlerLog）
│   │   └── Services/       # 商業邏輯層（DashboardService, ProductService）
│   ├── database/migrations/ # 資料表 Migration
│   └── resources/js/       # Vue 3 前端原始碼
│       ├── api/            # API 呼叫層（TypeScript）
│       ├── pages/          # 頁面組件（DashboardPage, ProductListPage, CrawlerLogsPage）
│       ├── plugins/        # Vuetify 主題設定
│       ├── router/         # Vue Router 路由設定
│       ├── stores/         # Pinia 狀態管理
│       └── types/          # TypeScript 型別定義
├── scraper/            # Python 爬蟲服務
│   ├── main.py         # 爬蟲主程式
│   ├── summarize.py    # Gemini ETL 整理腳本
│   ├── database_manager.py  # PostgreSQL 寫入管理
│   └── requirements.txt
├── openspec/           # 技術規範文件
│   └── specs/
├── docker-compose.yml  # 服務編排設定
├── Makefile            # 快速指令集
├── setup.sh            # 首次初始化腳本
└── .env.example        # 環境變數範本
```

---

## API 端點

所有 API 前綴 `/api/v1`，Rate Limit：60 req/min。

| 方法 | 路徑 | 說明 |
|------|------|------|
| GET | `/api/v1/dashboard/stats` | 首頁統計卡片數值 |
| GET | `/api/v1/dashboard/crawler-calendar` | 近 14 天爬蟲狀態日曆 |
| GET | `/api/v1/dashboard/token-trend` | 近 30 天 Token 消耗折線圖 |
| GET | `/api/v1/dashboard/logs` | 最近 50 筆爬蟲日誌 |
| GET | `/api/v1/products` | 商品分頁列表（支援搜尋、目的地篩選） |
| GET | `/api/v1/products/destinations` | 所有目的地清單 |
| GET | `/api/v1/products/{code}` | 商品詳情（含完整報價） |
| PATCH | `/api/v1/products/{code}/override` | 管理者手動覆蓋商品 |

---

## 爬蟲排程

Python 爬蟲容器依 Cron 設定自動執行：每日 **08:00** 與 **21:00**（CST）。

手動立刻執行：

```bash
make scraper-now
```

查看執行結果：

```bash
make logs-scraper
```

---

## Docker 服務清單

| 容器名稱 | 說明 | 對外 Port |
|---------|------|-----------|
| `travel_nginx` | 反向代理 + 靜態資源 | `80`（可由 `NGINX_PORT` 調整） |
| `travel_php` | PHP-FPM 8.3（Laravel） | 僅內部 9000 |
| `travel_postgres` | PostgreSQL 17 | `5432`（可由 `DB_EXTERNAL_PORT` 調整） |
| `travel_redis` | Redis 7 | `6379`（可由 `REDIS_EXTERNAL_PORT` 調整） |
| `travel_queue` | Laravel Queue Worker | — |
| `travel_scraper` | Python Scraper + Cron | — |

---

## 常見問題排解

**Q: `make setup` 卡在等待 PostgreSQL？**

確認 `.env` 中 `DB_PASSWORD` 已填入，且非空值。

**Q: 前端頁面空白或 404？**

```bash
make shell-php
npm run build   # 重新建置前端
```

**Q: 爬蟲沒有資料？**

確認 `.env` 中 `GEMINI_API_KEY` 已填入有效 Key，並執行 `make scraper-now` 觀察輸出。

**Q: 想重置整個資料庫？**

```bash
make fresh   # ⚠️ 警告：所有資料將被清除
```
