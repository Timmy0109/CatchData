"""
Travel System — Gemini 旅遊報告產生器
======================================
讀取最新爬蟲 JSON 資料，呼叫 Gemini API 產生 Markdown 格式報告。
"""

import glob
import json
import logging
import os
import sys
from datetime import datetime, timezone, timedelta

from dotenv import load_dotenv
from google import genai

logger = logging.getLogger(__name__)

TZ_TAIPEI  = timezone(timedelta(hours=8))
DATA_DIR   = "data"
GEMINI_MODEL_ID = os.getenv("GEMINI_MODEL", "gemini-2.5-flash")


def _load_env() -> str:
    """載入 .env 並回傳 Gemini API Key。

    Returns:
        GEMINI_API_KEY 字串。

    Raises:
        ValueError: 找不到 GEMINI_API_KEY 時。
    """
    load_dotenv()
    key = os.getenv("GEMINI_API_KEY")
    if not key:
        raise ValueError("找不到 GEMINI_API_KEY，請確認 .env 檔案設定")
    return key


def get_latest_json_file() -> str | None:
    """找出 data/ 目錄下最新的 travel_data JSON 檔案。

    Returns:
        最新 JSON 檔案路徑，若無則回傳 None。
    """
    patterns = [
        os.path.join(DATA_DIR, "travel_data_*.json"),
        "travel_data_*.json",  # 向下相容
    ]
    files: list[str] = []
    for pattern in patterns:
        files.extend(glob.glob(pattern))

    if not files:
        return None
    return max(files, key=os.path.getmtime)


def _build_prompt(data_str: str, now: datetime) -> str:
    """組裝 Gemini 分析 Prompt。

    Args:
        data_str: JSON 資料字串。
        now:      當前台北時間（用於顯示更新日期）。

    Returns:
        完整 Prompt 字串。
    """
    return f"""
你是一個專業的旅遊產品分析師。
我會給你一份旅行社同業 B2B 網站爬蟲抓下來的「計畫旅遊票 (機票)」JSON 格式資料。
請你務必「嚴格」按照我指定的格式來整理這份資料，並輸出為 Markdown。

【規則與邏輯說明】
1. 從資料的「日期」欄位 (例如 "2026/04/18(六)5天") 萃取出「出發年月」與「出發日期(MM/DD)」。
2. 依據【出發年月】作為大分類 (如 `2026/04月`)，並顯示今天日期為更新日。
3. 從「標題」中判斷出國家與城市，並加上對應國旗 (日本🇯🇵 韓國🇰🇷 新加坡🇸🇬 澳門🇲🇴)。
4. 從「標題」或「關鍵字」中判斷旅遊天數 (例如 5日、4日)。
5. 匯整相同的【航空】，並嘗試判斷出發地 (未標示高雄者預設寫「桃園出發」)。
6. 將相同【同業價格】的項目合併，後方列出所有對應的出發日期。
7. 如果有標題明確寫「午去午回」，則在價格上方獨立標註 `⭐午去午回`。

【格式嚴格要求】(請依樣畫葫蘆，不要自己發明其他描述或開場白)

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


def generate_report(json_file: str) -> None:
    """讀取 JSON 資料並呼叫 Gemini 生成 Markdown 報告。

    Args:
        json_file: 輸入 JSON 檔案路徑。

    Raises:
        Exception: Gemini API 呼叫失敗時。
    """
    logger.info("讀取資料檔案: %s", json_file)
    with open(json_file, encoding="utf-8") as f:
        data = json.load(f)

    data_str = json.dumps(data, ensure_ascii=False, indent=2)
    now      = datetime.now(TZ_TAIPEI)
    prompt   = _build_prompt(data_str, now)

    api_key = _load_env()
    client  = genai.Client(api_key=api_key)

    logger.info("正在呼叫 Gemini API (%s)，請稍候...", GEMINI_MODEL_ID)
    response = client.models.generate_content(model=GEMINI_MODEL_ID, contents=prompt)

    # 輸出至 data/ 目錄
    os.makedirs(DATA_DIR, exist_ok=True)
    base_name     = os.path.basename(json_file)
    report_name   = base_name.replace("travel_data_", "gemini_report_").replace(".json", ".md")
    report_path   = os.path.join(DATA_DIR, report_name)

    with open(report_path, "w", encoding="utf-8") as f:
        f.write(response.text)

    logger.info("分析完成，報告已儲存至: %s", report_path)


def main() -> None:
    """主程式：找出最新 JSON 並產生報告。"""
    latest = get_latest_json_file()
    if not latest:
        logger.error("找不到任何 travel_data JSON 檔案")
        sys.exit(1)

    try:
        generate_report(latest)
    except ValueError as e:
        # GEMINI_API_KEY 未設定時，以 WARNING 跳過而非 ERROR 中止
        logger.warning("跳過 Gemini 報告：%s", e)
    except Exception as e:
        logger.error("Gemini 報告產生失敗: %s", e, exc_info=True)
        sys.exit(1)


if __name__ == "__main__":
    logging.basicConfig(
        level=logging.INFO,
        format="%(asctime)s [%(levelname)s] %(message)s",
    )
    main()
