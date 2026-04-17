"""
手動觸發爬蟲檢查器
每分鐘由 cron 執行，查詢 scraper_triggers 表是否有 pending 任務。
"""

import logging
import os
import sys
from datetime import datetime, timezone, timedelta

import psycopg2
import psycopg2.extras

TZ_TAIPEI = timezone(timedelta(hours=8))

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(message)s",
    handlers=[
        logging.StreamHandler(sys.stdout),
        logging.FileHandler("/app/scraper.log", encoding="utf-8"),
    ],
)
logger = logging.getLogger(__name__)


def _conn() -> psycopg2.extensions.connection:
    return psycopg2.connect(
        host=os.getenv("DB_HOST", "postgres"),
        port=int(os.getenv("DB_PORT", "5432")),
        dbname=os.getenv("DB_DATABASE", "travel_db"),
        user=os.getenv("DB_USERNAME", "travel_user"),
        password=os.getenv("DB_PASSWORD", ""),
    )


def _now() -> datetime:
    return datetime.now(TZ_TAIPEI)


def check_and_run() -> None:
    with _conn() as conn:
        with conn.cursor(cursor_factory=psycopg2.extras.RealDictCursor) as cur:
            # 有 pending 任務？
            cur.execute(
                "SELECT id FROM scraper_triggers WHERE status = 'pending' ORDER BY created_at LIMIT 1"
            )
            row = cur.fetchone()
            if not row:
                return

            trigger_id = row["id"]

            # 已有 running 任務？跳過（避免重疊執行）
            cur.execute("SELECT id FROM scraper_triggers WHERE status = 'running' LIMIT 1")
            if cur.fetchone():
                logger.info("爬蟲正在執行中，略過此次手動觸發 (trigger_id=%s)", trigger_id)
                return

            # 標記為 running
            cur.execute(
                "UPDATE scraper_triggers SET status = 'running', started_at = %s WHERE id = %s",
                (_now(), trigger_id),
            )
        conn.commit()

    logger.info("開始執行手動觸發爬蟲 (trigger_id=%s)", trigger_id)

    try:
        from main import main as run_main  # noqa: PLC0415
        run_main()

        # 計算本次觸發後新增的筆數
        with _conn() as conn:
            with conn.cursor() as cur:
                cur.execute(
                    """
                    SELECT COALESCE(SUM(total_rows), 0)
                    FROM crawler_logs
                    WHERE run_date = CURRENT_DATE
                      AND created_at >= (
                          SELECT started_at FROM scraper_triggers WHERE id = %s
                      )
                    """,
                    (trigger_id,),
                )
                total_rows = int(cur.fetchone()[0])
            conn.commit()

        with _conn() as conn:
            with conn.cursor() as cur:
                cur.execute(
                    "UPDATE scraper_triggers SET status = 'done', finished_at = %s, total_rows = %s WHERE id = %s",
                    (_now(), total_rows, trigger_id),
                )
            conn.commit()

        logger.info("手動觸發爬蟲完成 (trigger_id=%s, rows=%d)", trigger_id, total_rows)

    except Exception as exc:  # noqa: BLE001
        logger.error("手動觸發爬蟲失敗 (trigger_id=%s): %s", trigger_id, exc, exc_info=True)
        with _conn() as conn:
            with conn.cursor() as cur:
                cur.execute(
                    "UPDATE scraper_triggers SET status = 'failed', finished_at = %s, error_message = %s WHERE id = %s",
                    (_now(), str(exc)[:500], trigger_id),
                )
            conn.commit()


if __name__ == "__main__":
    check_and_run()
