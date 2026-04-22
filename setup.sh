#!/usr/bin/env bash
# ============================================================
# Travel System — 一鍵初始化腳本
# 解決：laravel/ 目錄已有自訂檔案，無法直接 composer create-project
#
# 策略：在 Docker PHP 容器（Alpine）內安裝 Laravel 到暫存目錄，
#       再用 rsync --ignore-existing 合併（不覆蓋我們的自訂檔案），
#       最後設定 .env、APP_KEY、前端建置。
# ============================================================
set -euo pipefail

RED='\033[0;31m'; GREEN='\033[0;32m'; YELLOW='\033[1;33m'; NC='\033[0m'
info()  { echo -e "${GREEN}[✓]${NC} $1"; }
warn()  { echo -e "${YELLOW}[!]${NC} $1"; }
error() { echo -e "${RED}[✗]${NC} $1"; exit 1; }

# ── 0. 前置檢查 ──────────────────────────────────────────
command -v docker &>/dev/null || error "找不到 docker，請先安裝 Docker Desktop"
[ -f ".env" ] || { cp .env.example .env; warn ".env 已從 .env.example 複製，請先填入密碼再繼續"; read -p "按 Enter 繼續..."; }

# ── 1. 建置 PHP 映像（含 rsync、Node.js）─────────────────
info "建置 PHP 映像（含 rsync / Node.js，首次約 3 分鐘）..."
docker compose build php

# ── 2. 先啟動基礎服務（postgres + redis）─────────────────
info "啟動 PostgreSQL 與 Redis..."
docker compose up -d postgres redis
echo "等待資料庫健康檢查通過..."
for i in {1..30}; do
  docker compose exec postgres pg_isready -q \
    -U "$(grep ^DB_USERNAME .env | cut -d= -f2)" \
    -d "$(grep ^DB_DATABASE .env | cut -d= -f2)" \
    2>/dev/null && break || sleep 2
done
info "PostgreSQL 已就緒"

# ── 3. 在 PHP 容器內安裝 Laravel scaffold ────────────────
info "在 Docker 容器內安裝 Laravel 11 框架..."
info "（策略：/tmp/laravel_new → rsync --ignore-existing → /var/www/html）"

docker compose run --rm \
  -v "$(pwd)/laravel:/var/www/html" \
  php sh -c '
    set -e
    echo "→ composer create-project (laravel/laravel:^11.0)..."
    composer create-project laravel/laravel /tmp/laravel_new "^11.0" \
      --no-interaction --quiet --no-progress --no-scripts

    echo "→ rsync 合併（保留已存在的自訂檔案）..."
    rsync -a --ignore-existing /tmp/laravel_new/ /var/www/html/

    echo "→ 清理暫存..."
    rm -rf /tmp/laravel_new
    echo "✓ Laravel scaffold 合併完成"
  '

# ── 4. 建立並設定 laravel/.env ────────────────────────────
info "設定 Laravel .env..."
LARAVEL_ENV="laravel/.env"
[ -f "$LARAVEL_ENV" ] || cp "laravel/.env.example" "$LARAVEL_ENV" 2>/dev/null \
  || cp "laravel/.env.example.bak" "$LARAVEL_ENV" 2>/dev/null \
  || true

# 若 laravel/.env 不存在（Laravel 預設生成），從 laravel/.env.example 複製
[ -f "$LARAVEL_ENV" ] || cp "laravel/.env.example" "$LARAVEL_ENV"

_db_name=$(grep ^DB_DATABASE .env | cut -d= -f2)
_db_user=$(grep ^DB_USERNAME .env | cut -d= -f2)
_db_pass=$(grep ^DB_PASSWORD .env | cut -d= -f2)
_redis_pw=$(grep ^REDIS_PASSWORD .env | cut -d= -f2)
_port=$(grep ^NGINX_PORT .env | cut -d= -f2 || echo "80")

# macOS/Linux 相容的 sed
# macOS BSD sed 需要將空字串作為獨立引數：sed -i '' ...
# GNU sed（Linux / Homebrew gsed）則用：sed -i ...
if command -v gsed &>/dev/null; then
  _sedi() { gsed -i "$@"; }
elif sed --version 2>/dev/null | grep -q 'GNU sed'; then
  _sedi() { sed -i "$@"; }
else
  _sedi() { sed -i '' "$@"; }
fi

_sedi "s|^APP_URL=.*|APP_URL=http://localhost:${_port}|"   "$LARAVEL_ENV"
_sedi "s|^DB_CONNECTION=.*|DB_CONNECTION=pgsql|"          "$LARAVEL_ENV"
_sedi "s|^DB_HOST=.*|DB_HOST=postgres|"                   "$LARAVEL_ENV"
_sedi "s|^DB_PORT=.*|DB_PORT=5432|"                       "$LARAVEL_ENV"
_sedi "s|^DB_DATABASE=.*|DB_DATABASE=${_db_name}|"        "$LARAVEL_ENV"
_sedi "s|^DB_USERNAME=.*|DB_USERNAME=${_db_user}|"        "$LARAVEL_ENV"
_sedi "s|^DB_PASSWORD=.*|DB_PASSWORD=${_db_pass}|"        "$LARAVEL_ENV"
_sedi "s|^REDIS_HOST=.*|REDIS_HOST=redis|"                "$LARAVEL_ENV"
_sedi "s|^REDIS_PASSWORD=.*|REDIS_PASSWORD=${_redis_pw}|" "$LARAVEL_ENV"
_sedi "s|^CACHE_STORE=.*|CACHE_STORE=redis|"              "$LARAVEL_ENV"
_sedi "s|^SESSION_DRIVER=.*|SESSION_DRIVER=redis|"        "$LARAVEL_ENV"
_sedi "s|^QUEUE_CONNECTION=.*|QUEUE_CONNECTION=redis|"    "$LARAVEL_ENV"

info ".env 設定完成（DB: PostgreSQL / Cache: Redis）"

# ── 5. 強制套用我們的 package.json / vite.config.js ──────
# rsync --ignore-existing 已保留我們的版本，無需額外動作
info "自訂 package.json / vite.config.js 已保留（rsync --ignore-existing）"

# ── 6. 設定 SPA Catch-all 路由 ────────────────────────────
info "設定 routes/web.php（SPA catch-all）..."
cat > laravel/routes/web.php << 'PHPEOF'
<?php

use Illuminate\Support\Facades\Route;

/*
 * 所有非 /api 請求交由 Vue Router 處理
 * Blade 模板：resources/views/app.blade.php
 */
Route::get('/{any?}', fn () => view('app'))->where('any', '.*');
PHPEOF

# ── 7. 產生 APP_KEY ───────────────────────────────────────
info "產生 Laravel APP_KEY..."
docker compose run --rm \
  -v "$(pwd)/laravel:/var/www/html" \
  php sh -c 'php artisan key:generate --force && echo "✓ APP_KEY 生成完成"'

# ── 8. 安裝前端依賴並建置 ────────────────────────────────
info "npm install + vite build（Vue 3 + Vuetify 3）..."
docker compose run --rm \
  -v "$(pwd)/laravel:/var/www/html" \
  php sh -c '
    cd /var/www/html
    npm install --silent --no-fund
    npm run build
    echo "✓ 前端建置完成（dist 在 public/build/）"
  '

# ── 9. 啟動完整服務 ───────────────────────────────────────
info "啟動所有 Docker 服務..."
docker compose up -d

# ── 10. 設定 storage 權限 + 快取清除 ─────────────────────
info "設定 storage 權限..."
docker compose exec php sh -c "
  chmod -R 775 storage bootstrap/cache
  php artisan config:cache
  php artisan route:cache
  echo '✓ 快取已清除並重新生成'
"

PORT=$(grep ^NGINX_PORT .env | cut -d= -f2 || echo "80")
echo ""
echo -e "${GREEN}══════════════════════════════════════════${NC}"
echo -e "${GREEN}  🚀 Travel System 初始化完成！           ${NC}"
echo -e "${GREEN}  網址：http://localhost:${PORT}           ${NC}"
echo -e "${GREEN}══════════════════════════════════════════${NC}"
echo ""
echo "  下一步："
echo "  ① make migrate       執行資料庫 Migration"
echo "  ② make scraper-now   手動觸發第一次爬蟲"
echo "  ③ make logs          監控所有服務 Log"
echo ""
