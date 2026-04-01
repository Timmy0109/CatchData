# ── 使用官方 Python 3.11-slim 作為基底（比 3.10 更新、輕量）
FROM python:3.11-slim

# ── 設定容器內時區為台灣時間（避免深夜執行日期錯誤）
ENV TZ=Asia/Taipei
RUN ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone

# ── 設定工作目錄
WORKDIR /app

# ── 安裝系統依賴（BeautifulSoup html.parser 需要 libxml）
RUN apt-get update && apt-get install -y --no-install-recommends \
    cron \
    tzdata \
    && rm -rf /var/lib/apt/lists/*

# ── 複製 requirements.txt 並安裝 Python 套件
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

# ── 複製專案程式碼
COPY main.py summarize.py run_scraper.sh ./

# ── 確保腳本可執行
RUN chmod +x run_scraper.sh

# ── 設定 crontab（每天 08:00 及 21:00 CST 執行）
COPY crontab.txt /etc/cron.d/scraper-cron
RUN chmod 0644 /etc/cron.d/scraper-cron && \
    crontab /etc/cron.d/scraper-cron

# ── 建立 log 檔案（讓 tail 在第一次執行前不報錯）
RUN touch /app/scraper.log

# ── 啟動 cron 並持續追蹤 log
CMD ["bash", "-c", "cron && tail -f /app/scraper.log"]
