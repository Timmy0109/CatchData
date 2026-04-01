import glob
import json
import os
from datetime import datetime, timezone, timedelta
from google import genai
from dotenv import load_dotenv

# 載入 .env 檔案中定義的環境變數
load_dotenv()

# 1. 設定你的 Gemini API Key
GEMINI_API_KEY = os.getenv("GEMINI_API_KEY")
if not GEMINI_API_KEY:
    raise ValueError("找不到 GEMINI_API_KEY，請確認 .env 檔案是否設定正確！")
    
# 初始化 Gemini 用戶端
client = genai.Client(api_key=GEMINI_API_KEY)
MODEL = 'gemini-2.5-flash'

def get_latest_json_file(pattern="data/travel_data_*.json"):
    """找出 data/ 目錄下最新生成的 JSON 檔案"""
    files = glob.glob(pattern)
    if not files:
        # 向下相容：如果 data/ 沒有，嘗試找同層目錄
        files = glob.glob("travel_data_*.json")
    if not files:
        return None
    latest_file = max(files, key=os.path.getmtime)
    return latest_file

def main():
    latest_file = get_latest_json_file()
    if not latest_file:
        print("❌ 找不到任何 travel_data JSON 檔案！")
        return
    
    print(f"📂 正在讀取最新檔案: {latest_file}")
    with open(latest_file, 'r', encoding='utf-8') as f:
        data = json.load(f)

    # 將 JSON 資料轉成字串，準備餵給 Gemini
    # 為了避免超出 token 限制，如果資料量太大，可以考慮只傳遞特定欄位，這裡我們先全傳
    data_str = json.dumps(data, ensure_ascii=False, indent=2)

    # 使用台灣時間（UTC+8），確保深夜執行時日期正確
    now = datetime.now(timezone(timedelta(hours=8)))

    prompt = f"""
    你是一個專業的旅遊產品分析師。
    我會給你一份旅行社同業 B2B 網站爬蟲抓下來的「計畫旅遊票 (機票)」JSON 格式資料。
    請你務必「嚴格」按照我指定的格式來整理這份資料，並輸出為 Markdown。

    【規則與邏輯說明】
    1. 從資料的「日期」欄位 (例如 "2026/04/18(六)5天") 萃取出「出發年月」與「出發日期(MM/DD)」。
    2. 依據【出發年月】作為大分類 (如 `2026/04月`)，並顯示今天日期為更新日。
    3. 從「標題」中判斷出國家與城市 (例如: 標題有"東京"即歸類在 東京；"首爾"歸類在 首爾；"大阪"歸類在 大阪；"沖繩"歸類在 沖繩... 等)。並加上對應國旗 (日本🇯🇵 韓國🇰🇷 新加坡🇸🇬 澳門🇲🇴)。
    4. 從「標題」或「關鍵字」中判斷旅遊天數 (例如 5日、4日)。
    5. 匯整相同的【航空】(如 "樂桃航空", "酷航")，並嘗試判斷出發地 (大部分未標示高雄者預設寫「桃園出發」，若標題有高雄/KHH則寫「高雄出發」)。
    6. 將相同【同業價格】的項目合併，後方列出所有對應的出發日期。
    7. 如果有標題明確寫「午去午回」，或者是特殊航班名，則在價格上方獨立標註 (如 `⭐午去午回`，這點可用常理推斷或照著範例格式忽略沒有標示特殊時段的)。
    
    【格式嚴格要求】(請依樣畫葫蘆，不要自己發明其他多餘的描述或開場白)
    
    ====== 輸出範本開始 ======
    ### 2026/04月 ({now.strftime('%m/%d')}更新)
    🇯🇵日本機票總覽(04)🇯🇵

    🏙️ 東京
    ▪️5日
    ✔️ 樂桃航空 (桃園出發)
    $12,900 🔸 04/29、30、31
    $28,900 🔸 04/02

    ✔️ 酷航 (桃園出發)
    $11,900 🔸 04/13、19、22、31
    ⭐午去午回
    $11,900 🔸 04/25
    
    🇰🇷韓國機票總覽(04)🇰🇷

    🏙️ 首爾
    ▪️5日
    ...依此類推
    ====== 輸出範本結束 ======

    原始 JSON 資料如下：
    {data_str}
    
    請直接給出套用以上格式後的結果，不要有任何多餘的對話或說明。
    """

    print("🤖 正在將資料傳送給 Gemini 分析中，請稍候...")
    try:
        response = client.models.generate_content(model=MODEL, contents=prompt)
        
        # 報告輸出至 data/ 目錄
        base_name = os.path.basename(latest_file)
        report_name = base_name.replace("travel_data_", "gemini_report_").replace(".json", ".md")
        report_filename = os.path.join("data", report_name)
        os.makedirs("data", exist_ok=True)
        with open(report_filename, "w", encoding="utf-8") as f:
            f.write(response.text)
            
        print(f"✅ 分析完成！報告已儲存為: {report_filename}")
        
    except Exception as e:
        print(f"❌ Gemini API 請求失敗: {e}")

if __name__ == "__main__":
    main()
