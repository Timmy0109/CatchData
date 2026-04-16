import glob
import json
import os
import time
from datetime import datetime, timedelta

import requests
from bs4 import BeautifulSoup

# 1. 定義基礎 URL 與你想搜尋的關鍵字清單
base_url = "https://b2b-travel.liontravel.com/search/singlegrouplist"
keywords = ["樂桃東京計畫旅遊票5日","旅天下樂桃東京旅遊計劃票5日","GIT沖繩計畫旅遊票5日","GIT沖繩計畫旅遊票4日","虎航石垣島計畫旅遊票4日","虎航石垣島計畫旅遊票5日","GIT大阪計畫旅遊票5日","旅天下樂桃大阪旅遊計劃票5日","旅天下樂桃名古屋計劃票5日","首爾計畫旅遊票5D(酷航)","旅天下首爾旅遊計劃票５日(酷航)","旅天下新加坡旅遊計劃票4日","澳門旅遊計畫票含水舞間機場接送自由行3日"]
# keywords = ["旅天下新加坡旅遊計劃票4日"]

# 2. 模擬瀏覽器 Header (這非常重要，沒加可能會被擋)
headers = {
    'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
}

# 3. 清除超過 2 週的舊 JSON 檔案
def cleanup_old_files(pattern="travel_data_*.json", days=1):
    cutoff = datetime.now() - timedelta(days=days)
    deleted = []
    for path in glob.glob(pattern):
        mtime = datetime.fromtimestamp(os.path.getmtime(path))
        if mtime < cutoff:
            os.remove(path)
            deleted.append(path)
    all_files = glob.glob(pattern)
    if deleted:
        print(f"🗑️  已刪除 {len(deleted)} 個超過 {days} 天的舊檔案: {', '.join(deleted)}")
    remaining = [f for f in all_files if f not in deleted]
    print(f"📂  現有 JSON 檔案：{len(remaining)} 個{': ' + ', '.join(remaining) if remaining else ''}")

cleanup_old_files()

# 4. 儲存所有關鍵字的結果
all_data = {}

for kw in keywords:
    results = []
    print(f"正在抓取關鍵字: {kw}...")

    # --- 第一頁：先抓一次，確認總筆數 ---
    params = {
        'Country': 'TW',
        'WebCode': 'B2B',
        'GoDateStart': '2026-03-31',
        'GoDateEnd': '2029-03-31',
        'TravelType': '0',
        'NormGroup': kw,
        'Culture': 'zh-tw',
        'Currency': 'TWD',
        'Page': '1',
        'SortType': '3',
        'IsSold': 'true'
    }

    response = requests.get(base_url, params=params, headers=headers)
    if response.status_code != 200:
        print(f"  請求失敗 (HTTP {response.status_code})，跳過此關鍵字")
        continue

    soup = BeautifulSoup(response.text, 'html.parser')

    # 從 pg_list 的 data-totalcount 屬性計算總頁數（每頁 10 筆）
    pg_list = soup.select_one('.pg_list')
    total_count = int(pg_list['data-totalcount']) if pg_list and pg_list.get('data-totalcount') else 0
    per_page = 10
    total_pages = max(1, -(-total_count // per_page))  # 無條件進位除法
    print(f"  共 {total_count} 筆資料，分 {total_pages} 頁爬取")

    # --- 逐頁爬取 ---
    def parse_page(soup):
        """解析單頁的所有行程，回傳 list of dict"""
        page_results = []
        items = soup.find_all('div', class_='cd_wrap')
        for item in items:
            if "cd_title" in item.get('class', []):
                continue
            try:
                title    = item.select_one('.title_wrap .title').text.strip()
                day_info = item.select_one('.info .day').get_text(strip=True)
                flight_elem = item.select_one('.flight_m')
                flight   = flight_elem.get_text(strip=True) if flight_elem else "未知航空"
                available_span = item.find('span', string='可賣')
                can_sell = available_span.find_next_sibling('span').text if available_span else "0"
                price = "N/A"
                for p_div in item.select('.price'):
                    p_title = p_div.select_one('.title')
                    if p_title and "同業價" in p_title.get_text(strip=True):
                        price_span = p_div.select_one('.td-nu')
                        if price_span:
                            price = price_span.text.strip()
                        break
                page_results.append({
                    "標題": title,
                    "日期": day_info,
                    "航空": flight,
                    "可賣席次": can_sell,
                    "同業價格": price
                })
            except Exception as e:
                print(f"  解析某一列時出錯: {e}")
        return page_results

    # 第一頁已抓好，直接解析
    results.extend(parse_page(soup))

    # 第二頁起繼續爬
    for page in range(2, total_pages + 1):
        print(f"  抓取第 {page}/{total_pages} 頁...")
        params['Page'] = str(page)
        resp = requests.get(base_url, params=params, headers=headers)
        if resp.status_code != 200:
            print(f"  第 {page} 頁請求失敗，停止翻頁")
            break
        page_soup = BeautifulSoup(resp.text, 'html.parser')
        page_data = parse_page(page_soup)
        if not page_data:
            print(f"  第 {page} 頁無資料，提早結束")
            break
        results.extend(page_data)
        time.sleep(1)  # 頁與頁之間稍作休息

    # 收集此關鍵字的結果
    all_data[kw] = results

    # 印出該關鍵字所有結果
    print(f"\n--- {kw} 共抓取 {len(results)} 筆資料 ---")
    for res in results:
        print(f"[{res['日期']}] {res['標題']} | 航空: {res['航空']} | 剩餘: {res['可賣席次']} | 同業價格: {res['同業價格']}")
    print("-" * 50 + "\n")

    # 每個關鍵字之間多休息一下
    time.sleep(2)

# 4. 將所有結果寫出成 JSON 檔案
timestamp = datetime.now().strftime("%Y%m%d_%H%M%S")
output_path = f"travel_data_{timestamp}.json"
with open(output_path, 'w', encoding='utf-8') as f:
    json.dump(all_data, f, ensure_ascii=False, indent=2)

print(f"✅ 資料已儲存至 {output_path}")
