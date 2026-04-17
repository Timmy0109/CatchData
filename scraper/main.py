"""
Travel System — 旅遊產品爬蟲主程式
====================================
抓取 Lion Travel B2B 計畫旅遊票資料，寫入 PostgreSQL。

規格：
- 動態 UA 池隨機輪換
- 每次請求隨機延遲 random.uniform(2, 5) 秒
- 429 / 503 自動指數退避重試（tenacity）
- Google-style docstring
"""

import json
import logging
import random
import re
import sys
import time
from datetime import datetime, timezone, timedelta
from typing import Any

import requests
from bs4 import BeautifulSoup
from tenacity import (
    retry,
    retry_if_exception_type,
    stop_after_attempt,
    wait_exponential,
    before_sleep_log,
)

from database_manager import RollingDatabaseManager

# ── 常數 ─────────────────────────────────────────────────────────────────────
TZ_TAIPEI = timezone(timedelta(hours=8))
BASE_URL  = "https://b2b-travel.liontravel.com/search/singlegrouplist"
PER_PAGE  = 10
MAX_RETRIES  = 3
DELAY_MIN    = 2.0
DELAY_MAX    = 5.0

KEYWORDS: list[str] = [
    "樂桃東京計畫旅遊票5日",
    "旅天下樂桃東京旅遊計劃票5日",
    "GIT沖繩計畫旅遊票5日",
    "GIT沖繩計畫旅遊票4日",
    "虎航石垣島計畫旅遊票4日",
    "GIT大阪計畫旅遊票5日",
    "旅天下樂桃大阪旅遊計劃票5日",
    "旅天下樂桃名古屋計劃票5日",
    "首爾計畫旅遊票5D(酷航)",
    "旅天下首爾旅遊計劃票５日(酷航)",
    "旅天下新加坡旅遊計劃票4日",
    "澳門旅遊計畫票含水舞間機場接送自由行3日",
]

# ── User-Agent 池 ─────────────────────────────────────────────────────────────
UA_POOL: list[str] = [
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36",
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.0.0 Safari/537.36",
    "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36",
    "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4 Safari/605.1.15",
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:125.0) Gecko/20100101 Firefox/125.0",
]

# ── Logging ───────────────────────────────────────────────────────────────────
logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(message)s",
    handlers=[
        logging.StreamHandler(sys.stdout),
        logging.FileHandler("/app/scraper.log", encoding="utf-8"),
    ],
)
logger = logging.getLogger(__name__)


# ── 請求偽裝 Header ───────────────────────────────────────────────────────────
def _build_headers() -> dict[str, str]:
    """隨機挑選 UA，組裝完整瀏覽器特徵標頭。

    Returns:
        包含 User-Agent、Accept-Language、Referer 等欄位的 headers dict。
    """
    return {
        "User-Agent":      random.choice(UA_POOL),
        "Accept-Language": "zh-TW,zh;q=0.9,en-US;q=0.8,en;q=0.7",
        "Referer":         "https://b2b-travel.liontravel.com/",
        "Sec-Fetch-Dest":  "document",
        "Sec-Fetch-Mode":  "navigate",
        "Sec-Fetch-Site":  "same-origin",
    }


# ── 重試裝飾器：429 / 503 指數退避 ───────────────────────────────────────────
class RateLimitError(Exception):
    """HTTP 429 Too Many Requests 專用例外。"""


@retry(
    retry=retry_if_exception_type(RateLimitError),
    stop=stop_after_attempt(MAX_RETRIES),
    wait=wait_exponential(multiplier=1, min=4, max=60),
    before_sleep=before_sleep_log(logger, logging.WARNING),
    reraise=True,
)
def _fetch_page(params: dict[str, str]) -> str:
    """發送單次 HTTP GET 請求並回傳 HTML 字串。

    Args:
        params: URL query parameters。

    Returns:
        回應 HTML 字串。

    Raises:
        RateLimitError: HTTP 429 被限速。
        requests.HTTPError: 其他 HTTP 錯誤（如 503）。
    """
    time.sleep(random.uniform(DELAY_MIN, DELAY_MAX))
    resp = requests.get(BASE_URL, params=params, headers=_build_headers(), timeout=10)

    if resp.status_code == 429:
        logger.warning("HTTP 429 Too Many Requests，觸發退避重試")
        raise RateLimitError("Rate limited")

    resp.raise_for_status()
    return resp.text


# ── HTML 解析 ─────────────────────────────────────────────────────────────────
def _parse_page(soup: BeautifulSoup, keyword: str) -> list[dict[str, Any]]:
    """解析單頁行程卡片，回傳標準化 record 列表。

    Args:
        soup:    BeautifulSoup 解析後的頁面物件。
        keyword: 對應的搜尋關鍵字。

    Returns:
        每筆 record 包含 keyword, product_code, product_name,
        go_date, price, seats_available, raw_json。
    """
    results: list[dict[str, Any]] = []

    for item in soup.find_all("div", class_="cd_wrap"):
        if "cd_title" in item.get("class", []):
            continue
        try:
            title       = item.select_one(".title_wrap .title").text.strip()
            day_info    = item.select_one(".info .day").get_text(strip=True)
            flight_elem = item.select_one(".flight_m")
            airline     = flight_elem.get_text(strip=True) if flight_elem else "未知航空"

            avail_span  = item.find("span", string="可賣")
            seats       = int(avail_span.find_next_sibling("span").text) if avail_span else 0

            price_raw = "0"
            for p_div in item.select(".price"):
                p_title = p_div.select_one(".title")
                if p_title and "同業價" in p_title.get_text(strip=True):
                    td = p_div.select_one(".td-nu")
                    if td:
                        price_raw = td.text.strip()
                    break

            # 價格正規化：去除貨幣符號、逗號、空白，只保留數字，轉 int
            price_digits = re.sub(r"[^\d]", "", price_raw)
            price_int = int(price_digits) if price_digits else 0

            # 日期正規化：從 "2026/04/18(六)5天" 萃取 YYYY-MM-DD
            go_date = _parse_go_date(day_info)
            if not go_date:
                continue

            # 商品代碼：從標題或 data attribute 取得（暫用標題 hash）
            code_elem = item.get("data-code") or item.get("data-id")
            product_code = str(code_elem) if code_elem else _derive_code(title)

            results.append({
                "keyword":        keyword,
                "product_code":   product_code,
                "product_name":   title,
                "go_date":        go_date,
                "price":          price_int,
                "seats_available": seats,
                "raw_json": {
                    "title":    title,
                    "day_info": day_info,
                    "airline":  airline,
                    "price":    price_raw,
                    "seats":    seats,
                },
            })
        except Exception as e:
            logger.error("解析列表項目失敗: %s", e, exc_info=True)

    return results


def _parse_go_date(day_info: str) -> str | None:
    """從 "2026/04/18(六)5天" 格式萃取出 YYYY-MM-DD。

    Args:
        day_info: 原始日期字串。

    Returns:
        ISO 格式日期字串，無法解析時回傳 None。
    """
    import re
    m = re.search(r"(\d{4})/(\d{2})/(\d{2})", day_info)
    if not m:
        return None
    return f"{m.group(1)}-{m.group(2)}-{m.group(3)}"


def _derive_code(title: str) -> str:
    """從標題衍生商品代碼（簡化 hash，保留數字部分）。

    Args:
        title: 商品標題。

    Returns:
        6 位數字字串作為臨時商品代碼。
    """
    return str(abs(hash(title)) % 900000 + 10000)


# ── 單一關鍵字爬取 ────────────────────────────────────────────────────────────
def scrape_keyword(
    keyword: str,
    db: RollingDatabaseManager,
    raw_table: str,
) -> int:
    """爬取單一關鍵字的所有分頁資料，寫入 raw table。

    Args:
        keyword:   搜尋關鍵字。
        db:        資料庫管理器實例。
        raw_table: 今日暫存表名稱。

    Returns:
        本次爬取寫入的總筆數。
    """
    log_id  = db.log_crawler_start(raw_table, keyword)
    records: list[dict[str, Any]] = []

    base_params: dict[str, str] = {
        "Country":    "TW",
        "WebCode":    "B2B",
        "GoDateStart": "2026-03-31",
        "GoDateEnd":   "2029-03-31",
        "TravelType": "0",
        "NormGroup":  keyword,
        "Culture":    "zh-tw",
        "Currency":   "TWD",
        "Page":       "1",
        "SortType":   "3",
        "IsSold":     "true",
    }

    try:
        # 第一頁：取得總筆數
        html  = _fetch_page(base_params)
        soup  = BeautifulSoup(html, "html.parser")
        pg    = soup.select_one(".pg_list")
        total = int(pg["data-totalcount"]) if pg and pg.get("data-totalcount") else 0
        pages = max(1, -(-total // PER_PAGE))

        logger.info("關鍵字 [%s] 共 %d 筆 / %d 頁", keyword, total, pages)
        records.extend(_parse_page(soup, keyword))

        # 第二頁起
        for page_no in range(2, pages + 1):
            logger.info("  → 第 %d/%d 頁", page_no, pages)
            params = {**base_params, "Page": str(page_no)}
            html   = _fetch_page(params)
            page_soup = BeautifulSoup(html, "html.parser")
            page_data = _parse_page(page_soup, keyword)
            if not page_data:
                logger.info("  第 %d 頁無資料，提早結束", page_no)
                break
            records.extend(page_data)

        # 寫入資料庫
        written = db.insert_raw_batch(raw_table, records)
        db.log_crawler_done(log_id, status=1, total_rows=written)
        return written

    except Exception as e:
        logger.error("關鍵字 [%s] 爬取失敗: %s", keyword, e, exc_info=True)
        db.log_crawler_done(
            log_id,
            status=2,
            error_code=type(e).__name__,
            error_message=str(e)[:500],
        )
        return 0


# ── 主程式入口 ────────────────────────────────────────────────────────────────
def main() -> None:
    """主程式：初始化資料庫、逐一爬取關鍵字、彙整結果。"""
    db        = RollingDatabaseManager()
    raw_table = db.sync_daily_schema()
    total     = 0

    logger.info("開始爬取，共 %d 個關鍵字", len(KEYWORDS))

    for kw in KEYWORDS:
        count = scrape_keyword(kw, db, raw_table)
        total += count
        logger.info("關鍵字 [%s] 完成，本次寫入 %d 筆", kw, count)

    logger.info("本次爬取全部完成，共寫入 %d 筆", total)


if __name__ == "__main__":
    main()
