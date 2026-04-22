# ============================================================
# Python 3.11 Worker — Scraper + ETL (PostgreSQL 版)
# 支援：Rolling Raw Table、14天清理、PostgreSQL 寫入、手動觸發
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
COPY scraper/requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

# ── 複製爬蟲程式碼（build-time 備份；runtime 由 volume 覆蓋）──
COPY scraper/main.py scraper/summarize.py scraper/run_scraper.sh \
     scraper/check_manual_trigger.py scraper/database_manager.py ./
RUN chmod +x run_scraper.sh

# ── 預設 Crontab（容器啟動時會從 volume /app/crontab.txt 重新安裝）──
COPY scraper/crontab.txt /etc/cron.d/scraper-cron
RUN chmod 0644 /etc/cron.d/scraper-cron

# ── 初始化 log 檔案 ───────────────────────────────────────
RUN touch /app/scraper.log

# ── 啟動：匯出 env vars 供 cron 使用，安裝最新 crontab，再啟 cron ──
CMD ["bash", "-c", "printenv > /etc/environment && cp /app/crontab.txt /etc/cron.d/scraper-cron && chmod 0644 /etc/cron.d/scraper-cron && cron && tail -f /app/scraper.log"]
