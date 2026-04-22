"""
RollingDatabaseManager — PostgreSQL 爬蟲資料管理器
==================================================
Phase 1：每日建立 raw_travel_data_YYYYMMDD 暫存表（LIKE template）
         自動清理 14 天前的舊表
Phase 2：Upsert 正式表（10900→10999、同日期低價優先）
         寫入 crawler_logs 追蹤執行狀態
"""

import logging
import os
import re
from datetime import datetime, timedelta, timezone
from typing import Any

import psycopg2
import psycopg2.extras

logger = logging.getLogger(__name__)

TZ_TAIPEI                = timezone(timedelta(hours=8))
RAW_TABLE_RETENTION_DAYS = 14
PRODUCT_CODE_REMAP       = {"10900": "10999"}


def _now_taipei() -> datetime:
    """回傳台北時區當前時間。

    Returns:
        台北時區（UTC+8）的 datetime 物件。
    """
    return datetime.now(TZ_TAIPEI)


class RollingDatabaseManager:
    """封裝所有 PostgreSQL 操作，外部只需呼叫高階方法。

    所有 SQL 操作均透過 psycopg2 參數化查詢，防止 SQL Injection。
    動態表名（raw_travel_data_YYYYMMDD）僅使用內部生成的安全字串。
    """

    def __init__(self) -> None:
        self._dsn: dict[str, Any] = {
            "host":     os.getenv("DB_HOST", "postgres"),
            "port":     int(os.getenv("DB_PORT", "5432")),
            "dbname":   os.getenv("DB_DATABASE", "travel_db"),
            "user":     os.getenv("DB_USERNAME", "travel_user"),
            "password": os.getenv("DB_PASSWORD", ""),
        }

    # ── 連線 ──────────────────────────────────────────────────────────────────
    def _conn(self) -> psycopg2.extensions.connection:
        """建立並回傳 PostgreSQL 連線。

        Returns:
            psycopg2 connection 物件。
        """
        return psycopg2.connect(**self._dsn)

    # ── 今日表名 ──────────────────────────────────────────────────────────────
    def today_table(self) -> str:
        """回傳今日暫存表名稱（格式：raw_travel_data_YYYYMMDD）。

        Returns:
            今日暫存表名稱字串。
        """
        return f"raw_travel_data_{_now_taipei().strftime('%Y%m%d')}"

    # ── Phase 1：建表 + 14 天清理 ─────────────────────────────────────────────
    def sync_daily_schema(self) -> str:
        """建立今日暫存表並清除超過 14 天的舊表。

        1. 建立今日暫存表（LIKE template，繼承所有 INDEX）
        2. 列出所有 raw_travel_data_YYYYMMDD 表
        3. 日期超過 14 天 → DROP TABLE

        Returns:
            今日暫存表名稱。
        """
        today   = self.today_table()
        cutoff  = _now_taipei() - timedelta(days=RAW_TABLE_RETENTION_DAYS)

        with self._conn() as conn:
            with conn.cursor() as cur:
                # 建立今日表（表名為內部生成的安全字串）
                cur.execute(
                    f"CREATE TABLE IF NOT EXISTS {today} "  # noqa: S608
                    "(LIKE raw_travel_data_template INCLUDING ALL)"
                )

                cur.execute(
                    """
                    SELECT tablename FROM pg_tables
                    WHERE schemaname = 'public'
                      AND tablename ~ '^raw_travel_data_\\d{8}$'
                    """
                )
                tables = [row[0] for row in cur.fetchall()]

                dropped: list[str] = []
                for tbl in tables:
                    m = re.search(r"(\d{8})$", tbl)
                    if not m:
                        continue
                    tbl_date = datetime.strptime(m.group(1), "%Y%m%d").replace(
                        tzinfo=TZ_TAIPEI
                    )
                    if tbl_date < cutoff:
                        cur.execute(f"DROP TABLE IF EXISTS {tbl}")  # noqa: S608
                        dropped.append(tbl)

            conn.commit()

        if dropped:
            logger.info("已清除 %d 張過期暫存表：%s", len(dropped), ", ".join(dropped))
        logger.info("今日暫存表就緒：%s", today)
        return today

    # ── Phase 1：批次寫入原始資料 ─────────────────────────────────────────────
    def insert_raw_batch(self, table: str, records: list[dict[str, Any]]) -> int:
        """批次 INSERT 爬蟲原始資料。

        Args:
            table:   目標暫存表名稱。
            records: 每筆需含 keyword, product_code, product_name,
                     go_date, price, seats_available, raw_json。

        Returns:
            實際寫入的筆數。
        """
        if not records:
            return 0

        sql = f"""
            INSERT INTO {table}
                (keyword, product_code, product_name,
                 go_date, price, seats_available, raw_json)
            VALUES %s
        """  # noqa: S608
        values = [
            (
                r["keyword"],
                r["product_code"],
                r["product_name"],
                r["go_date"],
                r["price"],
                r.get("seats_available", 0),
                psycopg2.extras.Json(r.get("raw_json") or {}),
            )
            for r in records
        ]

        with self._conn() as conn:
            with conn.cursor() as cur:
                psycopg2.extras.execute_values(cur, sql, values, page_size=500)
            conn.commit()

        logger.info("寫入 %d 筆原始資料 → %s", len(values), table)
        return len(values)

    # ── Phase 2：取得未處理資料 ───────────────────────────────────────────────
    def get_unprocessed(self, table: str) -> list[dict[str, Any]]:
        """取得暫存表中尚未處理的資料列。

        Args:
            table: 暫存表名稱。

        Returns:
            processed_status = 0 的資料列（RealDictRow → dict）。
        """
        with self._conn() as conn:
            with conn.cursor(cursor_factory=psycopg2.extras.RealDictCursor) as cur:
                cur.execute(
                    f"SELECT * FROM {table} WHERE processed_status = 0 ORDER BY id"  # noqa: S608
                )
                return [dict(r) for r in cur.fetchall()]

    def mark_processed(
        self, table: str, ids: list[int], status: int = 1
    ) -> None:
        """標記資料處理狀態。

        Args:
            table:  暫存表名稱。
            ids:    要更新的 id 列表。
            status: 1 = 已處理；2 = 失敗。
        """
        if not ids:
            return
        with self._conn() as conn:
            with conn.cursor() as cur:
                cur.execute(
                    f"UPDATE {table} SET processed_status = %s WHERE id = ANY(%s)",  # noqa: S608
                    (status, ids),
                )
            conn.commit()

    # ── Phase 2：Upsert 正式商品主表 ─────────────────────────────────────────
    def upsert_product(self, data: dict[str, Any]) -> int:
        """Upsert products 表。

        業務規則：product_code == '10900' → 強制改為 '10999'。

        Args:
            data: 包含 product_code, product_name, keyword,
                  destination, duration_days, airline 的 dict。

        Returns:
            product.id（整數）。
        """
        code = PRODUCT_CODE_REMAP.get(data.get("product_code", ""), data["product_code"])

        sql = """
            INSERT INTO products
                (product_code, product_name, keyword,
                 destination, duration_days, airline)
            VALUES (%(code)s, %(name)s, %(keyword)s,
                    %(dest)s,  %(days)s,  %(airline)s)
            ON CONFLICT (product_code) DO UPDATE SET
                product_name  = EXCLUDED.product_name,
                destination   = EXCLUDED.destination,
                airline       = EXCLUDED.airline,
                updated_at    = NOW()
            RETURNING id
        """
        with self._conn() as conn:
            with conn.cursor() as cur:
                cur.execute(
                    sql,
                    {
                        "code":    code,
                        "name":    data["product_name"],
                        "keyword": data["keyword"],
                        "dest":    data.get("destination"),
                        "days":    data.get("duration_days"),
                        "airline": data.get("airline"),
                    },
                )
                product_id: int = cur.fetchone()[0]
            conn.commit()
        return product_id

    # ── Phase 2：Upsert 每日最低價 ───────────────────────────────────────────
    def upsert_price(
        self,
        product_id: int,
        product_code: str,
        go_date: str,
        price: int,
        seats: int,
        source_table: str,
    ) -> None:
        """同日期低價優先策略寫入價格，並記錄價格變化狀態。

        price_change 語意：
          'new'       — 首次出現的出發日期
          'decreased' — 新價格低於原價（previous_price 儲存舊值）
          'unchanged' — 新價格 >= 原價，價格未變動

        Args:
            product_id:   products.id 外鍵。
            product_code: 商品代碼（自動套用 10900→10999 規則）。
            go_date:      出發日期（YYYY-MM-DD）。
            price:        報價（TWD 整數）。
            seats:        剩餘座位數。
            source_table: 來源暫存表名稱（可追溯）。
        """
        code = PRODUCT_CODE_REMAP.get(product_code, product_code)

        sql = """
            INSERT INTO product_prices
                (product_id, product_code, go_date,
                 price, seats_available, source_table,
                 price_change, previous_price)
            VALUES (%(pid)s, %(code)s, %(date)s,
                    %(price)s, %(seats)s, %(src)s,
                    'new', NULL)
            ON CONFLICT (product_code, go_date) DO UPDATE SET
                price           = CASE
                    WHEN product_prices.admin_override THEN product_prices.price
                    WHEN product_prices.price > EXCLUDED.price THEN EXCLUDED.price
                    ELSE product_prices.price
                END,
                seats_available = CASE
                    WHEN product_prices.admin_override THEN product_prices.seats_available
                    WHEN product_prices.price > EXCLUDED.price THEN EXCLUDED.seats_available
                    ELSE product_prices.seats_available
                END,
                source_table    = EXCLUDED.source_table,
                previous_price  = CASE
                    WHEN product_prices.admin_override THEN product_prices.previous_price
                    ELSE product_prices.price
                END,
                price_change    = CASE
                    WHEN product_prices.admin_override THEN product_prices.price_change
                    WHEN product_prices.price > EXCLUDED.price THEN 'decreased'
                    ELSE 'unchanged'
                END,
                updated_at      = NOW()
        """
        with self._conn() as conn:
            with conn.cursor() as cur:
                cur.execute(
                    sql,
                    {
                        "pid":   product_id,
                        "code":  code,
                        "date":  go_date,
                        "price": price,
                        "seats": seats,
                        "src":   source_table,
                    },
                )
            conn.commit()

    # ── 爬蟲日誌 ─────────────────────────────────────────────────────────────
    def log_crawler_start(self, raw_table: str, keyword: str) -> int:
        """建立執行中記錄。

        Args:
            raw_table: 今日暫存表名稱。
            keyword:   正在執行的關鍵字。

        Returns:
            新建立的 crawler_logs.id。
        """
        sql = """
            INSERT INTO crawler_logs
                (run_date, raw_table, keyword, status)
            VALUES (%s, %s, %s, 0)
            RETURNING id
        """
        run_date = _now_taipei().date()
        with self._conn() as conn:
            with conn.cursor() as cur:
                cur.execute(sql, (run_date, raw_table, keyword))
                log_id: int = cur.fetchone()[0]
            conn.commit()
        return log_id

    def log_crawler_done(
        self,
        log_id: int,
        status: int,
        total_rows: int = 0,
        token_used: int = 0,
        error_code: str | None = None,
        error_message: str | None = None,
    ) -> None:
        """更新爬蟲執行結果。

        Args:
            log_id:        crawler_logs.id。
            status:        0=執行中 1=成功 2=失敗。
            total_rows:    本次寫入筆數。
            token_used:    Gemini Token 消耗量。
            error_code:    例外類別名稱（失敗時）。
            error_message: 錯誤訊息（失敗時，截斷至 500 字）。
        """
        sql = """
            UPDATE crawler_logs SET
                status        = %s,
                total_rows    = %s,
                token_used    = %s,
                error_code    = %s,
                error_message = %s,
                updated_at    = NOW()
            WHERE id = %s
        """
        with self._conn() as conn:
            with conn.cursor() as cur:
                cur.execute(
                    sql,
                    (status, total_rows, token_used, error_code, error_message, log_id),
                )
            conn.commit()
