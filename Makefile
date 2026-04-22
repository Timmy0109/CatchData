# ============================================================
# Travel System — Makefile 快速指令
# 使用：make <指令名稱>
# ============================================================

.PHONY: help setup up down build restart logs logs-php logs-nginx logs-scraper \
        shell-php shell-python shell-postgres \
        migrate fresh seed artisan composer scraper-now pg-dump pg-restore

# ── 預設：顯示說明 ────────────────────────────────────────
help:
	@echo ""
	@echo "  🚀 Travel System — 可用指令"
	@echo "  ────────────────────────────────────────────"
	@echo "  make setup            ★ 首次安裝：合併 Laravel + 前端建置（必須先執行）"
	@echo "  make up               啟動所有容器 (背景執行)"
	@echo "  make down             停止並移除容器"
	@echo "  make build            重新建置所有映像"
	@echo "  make restart          重啟所有服務"
	@echo "  make logs             即時檢視所有容器 log"
	@echo "  make logs-php         PHP 容器 log"
	@echo "  make logs-nginx       Nginx 容器 log"
	@echo "  make logs-scraper     爬蟲容器 log"
	@echo "  make shell-php        進入 PHP 容器 bash"
	@echo "  make shell-python     進入 Python 爬蟲容器 bash"
	@echo "  make shell-postgres   進入 PostgreSQL psql 互動介面"
	@echo "  make migrate          執行 Laravel Migration"
	@echo "  make fresh            重置 DB 並重跑 Migration + Seed"
	@echo "  make seed             執行 Database Seeder"
	@echo "  make artisan CMD=     執行 artisan 指令"
	@echo "  make composer CMD=    執行 composer 指令"
	@echo "  make scraper-now      立刻手動觸發爬蟲"
	@echo "  make pg-dump          備份 PostgreSQL 資料庫"
	@echo "  make pg-restore FILE= 還原備份 (e.g. make pg-restore FILE=backup.sql)"
	@echo "  ────────────────────────────────────────────"
	@echo ""

# ── 首次安裝（解決 laravel/ 非空目錄問題）────────────────
setup:
	@echo "🔧  開始初始化 Travel System..."
	@bash setup.sh

# ── 容器管理 ──────────────────────────────────────────────
up:
	docker compose up -d
	@echo "✅  所有服務已啟動，網站：http://localhost"

down:
	docker compose down
	@echo "🛑  所有容器已停止"

build:
	docker compose build --no-cache
	@echo "🔨  映像重新建置完成"

restart:
	docker compose restart
	@echo "🔄  所有容器已重啟"

# ── Log 監控 ──────────────────────────────────────────────
logs:
	docker compose logs -f --tail=100

logs-php:
	docker compose logs -f --tail=100 php

logs-nginx:
	docker compose logs -f --tail=100 nginx

logs-scraper:
	docker compose logs -f --tail=200 scraper

# ── Shell 存取 ────────────────────────────────────────────
shell-php:
	docker compose exec php bash

shell-python:
	docker compose exec scraper bash

shell-postgres:
	docker compose exec postgres psql -U $(shell grep ^DB_USERNAME .env | cut -d= -f2) \
	    -d $(shell grep ^DB_DATABASE .env | cut -d= -f2)

# ── Laravel 指令 ──────────────────────────────────────────
migrate:
	docker compose exec php php artisan migrate --force

fresh:
	docker compose exec php php artisan migrate:fresh --seed --force

seed:
	docker compose exec php php artisan db:seed --force

artisan:
	docker compose exec php php artisan $(CMD)

composer:
	docker compose exec php composer $(CMD)

# ── 手動觸發爬蟲 ─────────────────────────────────────────
scraper-now:
	docker compose exec scraper bash /app/run_scraper.sh
	@echo "🕷️  爬蟲已手動觸發，請用 make logs-scraper 查看進度"

# ── PostgreSQL 備份 / 還原 ────────────────────────────────
pg-dump:
	docker compose exec postgres pg_dump \
	    -U $(shell grep ^DB_USERNAME .env | cut -d= -f2) \
	    $(shell grep ^DB_DATABASE .env | cut -d= -f2) \
	    > backup_$(shell date +%Y%m%d_%H%M%S).sql
	@echo "📦  備份完成"

pg-restore:
	docker compose exec -T postgres psql \
	    -U $(shell grep ^DB_USERNAME .env | cut -d= -f2) \
	    -d $(shell grep ^DB_DATABASE .env | cut -d= -f2) \
	    < $(FILE)
	@echo "♻️   還原完成"
