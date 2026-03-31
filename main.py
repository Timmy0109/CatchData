import requests
from bs4 import BeautifulSoup
import time

# 1. 定義基礎 URL 與你想搜尋的關鍵字清單
base_url = "https://b2b-travel.liontravel.com/search/singlegrouplist"
keywords = ["樂桃東京計畫旅遊票5日","旅天下樂桃東京旅遊計劃票5日","GIT沖繩計畫旅遊票5日","GIT沖繩計畫旅遊票4日","虎航石垣島計畫旅遊票4日","GIT大阪計畫旅遊票5日","旅天下樂桃大阪旅遊計劃票5日","旅天下樂桃名古屋計劃票5日","首爾計畫旅遊票5D(酷航)","旅天下首爾旅遊計劃票５日(酷航)","旅天下新加坡旅遊計劃票4日","澳門旅遊計畫票含水舞間機場接送自由行3日"]
# keywords = ["旅天下新加坡旅遊計劃票4日"]

# 2. 模擬瀏覽器 Header (這非常重要，沒加可能會被擋)
headers = {
    'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
}

for kw in keywords:
    results = []
    # 3. 抽換參數
    params = {
        'Country': 'TW',
        'WebCode': 'B2B',
        'GoDateStart': '2026-03-31',
        'GoDateEnd': '2029-03-31',
        'TravelType': '0',
        'NormGroup': kw, # 這裡就是你的關鍵字
        'Culture': 'zh-tw',
        'Currency': 'TWD',
        'Page': '1',
        'SortType': '3',
        'IsSold': 'true'
    }

    print(f"正在抓取關鍵字: {kw}...")
    response = requests.get(base_url, params=params, headers=headers)
    
    if response.status_code == 200:
        # 成功抓回 HTML，進入解析階段
        soup = BeautifulSoup(response.text, 'html.parser')
        # 1. 找到所有產品區塊 (跳過第一個標題列，通常標題列 class 會包含 cd_title)
        # 我們找 class 包含 cd_wrap 但不包含 cd_title 的 div
        items = soup.find_all('div', class_='cd_wrap')

        if not items:
                # 沒抓到行程區塊，可能是沒有資料了，退出換下個關鍵字
                break

        for item in items:
            # 檢查是否為資料列（排除標題列）
            if "cd_title" in item.get('class', []):
                continue

            try:
                # A. 抓取標題 (在 class="title" 的 div 裡)
                title = item.select_one('.title_wrap .title').text.strip()

                # B. 抓取日期 (在 class="day" 的 div 裡，把多個 span 合併)
                # 我們只想要日期部分，可以用 join 把裡面的文字串起來
                day_info = item.select_one('.info .day').get_text(strip=True)
                
                # E. 抓取航空公司 (在 class="flight_m" 的區塊裡)
                # 有些橫列可能沒有航空公司的標籤，我們需要做空值檢查 (if flight_elem)
                flight_elem = item.select_one('.flight_m')
                flight = flight_elem.get_text(strip=True) if flight_elem else "未知航空"

                # C. 抓取可賣席次
                # 邏輯：先找到文字是 "可賣" 的 span，再找它旁邊的 span
                available_span = item.find('span', string='可賣')
                can_sell = available_span.find_next_sibling('span').text if available_span else "0"

                # D. 抓取同業價 (在 class="price" 且標題為 "同業價" 的區塊)
                # 一個項目中可能有多個 price 區塊，我們需要尋找 title 包含「同業價」的那個
                price = "N/A"
                for p_div in item.select('.price'):
                    p_title = p_div.select_one('.title')
                    if p_title and "同業價" in p_title.get_text(strip=True):
                        price_span = p_div.select_one('.td-nu')
                        if price_span:
                            price = price_span.text.strip()
                        break

                results.append({
                    "標題": title,
                    "日期": day_info,
                    "航空": flight,
                    "可賣席次": can_sell,
                    "同業價格": price
                })

            except Exception as e:
                # 預防某些欄位缺失導致報錯
                print(f"解析某一列時出錯: {e}")

    # 印出該關鍵字所有的結果測試
    print(f"\n--- {kw} 共抓取 {len(results)} 筆資料 ---")
    for res in results:
        print(f"[{res['日期']}] {res['標題']} | 航空: {res['航空']} | 剩餘: {res['可賣席次']} | 同業價格: {res['同業價格']}")
    print("-" * 50 + "\n")

    # 每個關鍵字做完後休息一下
    time.sleep(2)