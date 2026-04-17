#!/bin/bash
# 自動爬蟲排程腳本
# 由 crontab 在每天 08:00 及 21:00 呼叫

# 切換到專案目錄（相容 Docker /app 與本機路徑）
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

# 確保 data 目錄存在（用於存放 JSON 資料與 Gemini 報告）
mkdir -p data

# 記錄執行時間到 log 檔
echo "========================================" >> scraper.log
echo "▶ 開始執行: $(date '+%Y-%m-%d %H:%M:%S')" >> scraper.log

# 執行爬蟲（輸出同時寫入 log，保留最近 5000 行）
python3 main.py >> scraper.log 2>&1

echo "✅ 爬蟲執行完成: $(date '+%Y-%m-%d %H:%M:%S')" >> scraper.log

# Gemini AI 分析暫停（Token 問題）；summarize.py 保留供日後恢復使用
# echo "▶ 開始產生 Gemini 報告..." >> scraper.log
# python3 summarize.py >> scraper.log 2>&1
# echo "✅ 報告產生完成: $(date '+%Y-%m-%d %H:%M:%S')" >> scraper.log

# 將產出的 JSON 移到 data/ 目錄
mv travel_data_*.json data/ 2>/dev/null || true
# mv gemini_report_*.md data/ 2>/dev/null || true

# 只保留 log 最後 5000 行，避免檔案無限增長
tail -n 5000 scraper.log > scraper.log.tmp && mv scraper.log.tmp scraper.log
