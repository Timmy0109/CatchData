"""
RollingDatabaseManager — PostgreSQL 爬蟲資料管理器
================================================
Phase 1：每日建立 raw_travel_data_YYYYMMDD 暫存表（LIKE template）
         自動清理 14 天前的舊表
Phase 2：Upsert 正式表（10900→10999、同日期低價優先）
         寫入 crawler_logs 追蹤執行狀態
"""

import os
import re
import json
import psycopg2
import psycopg2.extras
from datetime import datetime, timedelta, timezone

TZ_TAIPEI = timezone(timedelta(hours=8))
RAW_TABLE_RETENTION_DAYS = 14


def _now_taipei() -> datetime:
    return datetime.now(TZ_TAIPEI)


class RollingDatabaseManager:
    """
    封裝所有 PostgreSQL 操作，外部只需呼叫高階方法。
    """

    def __init__(self):
        self._dsn = dict(
            host=os.getenv("DB_HOST", "postgres"),
            port=int(os.getenv("DB_PORT", 5432)),
            dbname=os.getenv("DB_DATABASE", "travel_db"),
            user=os.getenv("DB_USERNAME", "travel_user"),
            password=os.getenv("DB_PASSWORD", ""),
        )

    # ── 連線 ──────────────────────────────────────────────────
    def _conn(self):
        return psycopg2.connect(**self._dsn)

    # ── 今日表名 ──────────────────────────────────────────────
    def today_table(self) -> str:
        return f"raw_travel_data_{_now_taipei().strftime('%Y%m%d')}"

    # ── Phase 1：建表 + 14 天清理 ─────────────────────────────
    def sync_daily_schema(self) -> str:
        """
        1. 建立今日暫存表（LIKE template，繼承所有 INDEX）
        2. 列出所有 raw_travel_data_YYYYMMDD 表
        3. 日期 > 14 天 → DROP TABLE
        回傳今日表名
        """
        today = self.today_table()
        cutoff = _now_taipei() - timedelta(days=RAW_TABLE_RETENTION_DAYS)

        with self._conn() as conn:
            with conn.cursor() as cur:
                # ① 建立今日表
                cur.execute(
                    f"CREATE TABLE IF NOT EXISTS {today} "
                    "(LIKE raw_travel_data_template INCLUDING ALL)"
                )

                # ② 取得所有 raw_ 暫存表
                cur.execute(
                    """
                    SELECT tablename FROM pg_tables
                    WHERE schemaname = 'public'
                      AND tablename ~ '^raw_travel_data_\\d{8}$'
                    """
                )
                tables = [row[0] for row in cur.fetchall()]

                # ③ 超過 14 天 → DROP
                dropped = []
                for tbl in tables:
                    m = re.search(r"(\d{8})$", tbl)
                    if not m:
                        continue
                    tbl_date = datetime.strptime(m.group(1), "%Y%m%d").replace(
                        tzinfo=TZ_TAIPEI
                    )
                    if tbl_date < cutoff:
                        cur.execute(f"DROP TABLE IF EXISTS {tbl}")
                        dropped.append(tbl)

            conn.commit()

        if dropped:
            print(f"🗑️  已清除 {len(dropped)} 張過期暫存表：{', '.join(dropped)}")
        print(f"✅  今日暫存表就緒：{today}")
        return today

    # ── Phase 1：寫入原始資料 ─────────────────────────────────
    def insert_raw_batch(self, table: str, records: list[dict]) -> int:
        """
        批次 INSERT 爬蟲原始資料，processed_status 預設 0（未處理）。
        records 每筆需含：keyword, product_code, product_name,
                          go_date, price, seats_available, raw_json
        """
        if not records:
            return 0

        sql = f"""
            INSERT INTO {table}
                (keyword, product_code, product_name,
                 go_date, price, seats_available, raw_json)
            VALUES %s
        """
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

        print(f"📥  寫入 {len(values)} 筆原始資料 → {table}")
        return len(values)

    # ── Phase 2：取得未處理資料 ───────────────────────────────
    def get_unprocessed(self, table: str) -> list[dict]:
        """SELECT processed_status = 0 的未處理資料"""
        with self._conn() as conn:
            with conn.cursor(
                cursor_factory=psycopg2.extras.RealDictCursor
            ) as cur:
                cur.execute(
                    f"SELECT * FROM {table} WHERE processed_status = 0 ORDER BY id"
                )
                return [dict(r) for r in cur.fetchall()]

    def mark_processed(self, table: str, ids: list[int], status: int = 1):
        """標記已處理（status=1）或失敗（status=2）"""
        if not ids:
            return
        with self._conn() as conn:
            with conn.cursor() as cur:
                cur.execute(
                    f"UPDATE {table} SET processed_status = %s "
                    "WHERE id = ANY(%s)",
                    (status, ids),
                )
            conn.commit()

    # ── Phase 2：Upsert 正式商品主表 ─────────────────────────
    def upsert_product(self, data: dict) -> int:
        """
        Upsert products 表。
        業務規則：product_code == '10900' → 強制改為 '10999'
        回傳 product.id
        """
        code = "10999" if data.get("product_code") == "10900" else data["product_code"]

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
                    dict(
                        code=code,
                        name=data["product_name"],
                        keyword=data["keyword"],
                        dest=data.get("destination"),
                        days=data.get("duration_days"),
                        airline=data.get("airline"),
                    ),
                )
                product_id = cur.fetchone()[0]
            conn.commit()
        return product_id

    # ── Phase 2：Upsert 每日最低價 ───────────────────────────
    def upsert_price(
        self,
        product_id: int,
        product_code: str,
        go_date: str,
        price: int,
        seats: int,
        source_table: str,
    ):
        """
        同日期低價優先：ON CONFLICT + WHERE product_prices.price > EXCLUDED.price
        """
        if product_code == "10900":
            product_code = "10999"

        sql = """
            INSERT INTO product_prices
                (product_id, product_code, go_date,
                 price, seats_available, source_table)
            VALUES (%(pid)s, %(code)s, %(date)s,
                    %(price)s, %(seats)s, %(src)s)
            ON CONFLICT (product_code, go_date) DO UPDATE SET
                price           = EXCLUDED.price,
                seats_available = EXCLUDED.seats_available,
                source_table    = EXCLUDED.source_table,
                updated_at      = NOW()
            WHERE product_prices.price > EXCLUDED.price
        """
        with self._conn() as conn:
            with conn.cursor() as cur:
                cur.execute(
                    sql,
                    dict(
                        pid=product_id,
                        code=product_code,
                        date=go_date,
                        price=price,
                        seats=seats,
                        src=source_table,
                    ),
                )
            conn.commit()

    # ── 爬蟲日誌 ─────────────────────────────────────────────
    def log_crawler_start(self, raw_table: str, keyword: str) -> int:
        """建立執行中記錄，回傳 log_id"""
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
                log_id = cur.fetchone()[0]
            conn.commit()
        return log_id

    def log_crawler_done(
        self,
        log_id: int,
        status: int,
        total_rows: int = 0,
        token_used: int = 0,
        error_code: str = None,
        error_message: str = None,
    ):
        """更新爬蟲執行結果"""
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
