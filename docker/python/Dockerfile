# ============================================================
# Python 3.11 Worker — Scraper + Gemini ETL (PostgreSQL 版)
# 支援：Rolling Raw Table、14天清理、PostgreSQL 寫入
# ============================================================
FROM python:3.11-slim

# ── 時區 ──────────────────────────────────────────────────
ENV TZ=Asia/Taipei
RUN ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone

# ── 系統依賴（postgresql-client 提供 psql / pg_isready）──
RUN apt-get update && apt-get install -y --no-install-recommends \
    cron \
    tzdata \
    postgresql-client \
    && rm -rf /var/lib/apt/lists/*

# ── 工作目錄 ──────────────────────────────────────────────
WORKDIR /app

# ── Python 依賴（先複製 requirements，善用 Layer Cache）──
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

# ── 複製爬蟲程式碼 ────────────────────────────────────────
COPY main.py summarize.py run_scraper.sh ./
RUN chmod +x run_scraper.sh

# ── 設定 Crontab（08:00 & 21:00 CST）────────────────────
COPY crontab.txt /etc/cron.d/scraper-cron
RUN chmod 0644 /etc/cron.d/scraper-cron && \
    crontab /etc/cron.d/scraper-cron

# ── 初始化 log 檔案 ───────────────────────────────────────
RUN touch /app/scraper.log

# ── 啟動 cron + 持續追蹤 log ─────────────────────────────
CMD ["bash", "-c", "cron && tail -f /app/scraper.log"]
