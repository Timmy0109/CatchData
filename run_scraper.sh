#!/bin/bash
# 自動爬蟲排程腳本
# 由 crontab 在每天 08:00 及 21:00 呼叫

# 切換到專案目錄（cron 不繼承 shell 的工作目錄）
cd /Users/timoli/catchData

# 記錄執行時間到 log 檔
echo "========================================" >> scraper.log
echo "▶ 開始執行: $(date '+%Y-%m-%d %H:%M:%S')" >> scraper.log

# 執行爬蟲（輸出同時寫入 log，保留最近 5000 行）
/Library/Frameworks/Python.framework/Versions/3.14/bin/python3 main.py >> scraper.log 2>&1

echo "✅ 爬蟲執行完成: $(date '+%Y-%m-%d %H:%M:%S')" >> scraper.log

# 執行 AI 分析 (輸出寫入 log)
echo "▶ 開始產生 Gemini 報告..." >> scraper.log
/Library/Frameworks/Python.framework/Versions/3.14/bin/python3 summarize.py >> scraper.log 2>&1
echo "✅ 報告產生完成: $(date '+%Y-%m-%d %H:%M:%S')" >> scraper.log

# 只保留 log 最後 5000 行，避免檔案無限增長
tail -n 5000 scraper.log > scraper.log.tmp && mv scraper.log.tmp scraper.log
