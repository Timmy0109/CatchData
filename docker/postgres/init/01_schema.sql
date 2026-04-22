-- ============================================================
-- Travel System — PostgreSQL 17 初始化 Schema
-- 暫存表模板 (raw) + 正式表 (production)
-- ============================================================

SET timezone = 'Asia/Taipei';

-- ============================================================
-- 共用：自動更新 updated_at 的 Trigger 函式
-- （PostgreSQL 無 ON UPDATE CURRENT_TIMESTAMP，需手動建立）
-- ============================================================
CREATE OR REPLACE FUNCTION trigger_set_updated_at()
RETURNS TRIGGER AS $$
BEGIN
  NEW.updated_at = NOW();
  RETURN NEW;
END;
$$ LANGUAGE plpgsql;


-- ============================================================
-- ENUM 型別定義
-- ============================================================
DO $$ BEGIN
  CREATE TYPE user_role   AS ENUM ('member', 'admin');
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

DO $$ BEGIN
  CREATE TYPE order_status AS ENUM ('pending', 'confirmed', 'cancelled');
EXCEPTION WHEN duplicate_object THEN NULL; END $$;


-- ============================================================
-- 1. 爬蟲日誌表
-- ============================================================
CREATE TABLE IF NOT EXISTS crawler_logs (
  id              BIGSERIAL       PRIMARY KEY,
  run_date        DATE            NOT NULL,
  raw_table       VARCHAR(60)     NOT NULL,
  keyword         VARCHAR(200)    NOT NULL,
  status          SMALLINT        NOT NULL DEFAULT 0,   -- 0=執行中 1=成功 2=失敗
  error_code      VARCHAR(20),
  error_message   TEXT,
  total_rows      INTEGER         NOT NULL DEFAULT 0,
  token_used      INTEGER         NOT NULL DEFAULT 0,
  created_at      TIMESTAMPTZ     NOT NULL DEFAULT NOW(),
  updated_at      TIMESTAMPTZ     NOT NULL DEFAULT NOW()
);

COMMENT ON COLUMN crawler_logs.status      IS '0=執行中 1=成功 2=失敗';
COMMENT ON COLUMN crawler_logs.token_used  IS 'Gemini Token 消耗量';

CREATE INDEX IF NOT EXISTS idx_crawler_logs_run_date ON crawler_logs (run_date);
CREATE INDEX IF NOT EXISTS idx_crawler_logs_status   ON crawler_logs (status);

CREATE OR REPLACE TRIGGER set_crawler_logs_updated_at
  BEFORE UPDATE ON crawler_logs
  FOR EACH ROW EXECUTE FUNCTION trigger_set_updated_at();


-- ============================================================
-- 2. 暫存表模板（每日由 Python 動態 CREATE TABLE ... LIKE 複製）
--    命名規則：raw_travel_data_YYYYMMDD
-- ============================================================
CREATE TABLE IF NOT EXISTS raw_travel_data_template (
  id                BIGSERIAL     PRIMARY KEY,
  keyword           VARCHAR(200)  NOT NULL,
  product_code      VARCHAR(50)   NOT NULL,
  product_name      VARCHAR(500)  NOT NULL,
  go_date           DATE          NOT NULL,
  price             INTEGER       NOT NULL,             -- 價格(TWD)
  seats_available   SMALLINT      NOT NULL DEFAULT 0,
  raw_json          JSONB,                              -- 原始資料（JSONB 支援索引查詢）
  processed_status  SMALLINT      NOT NULL DEFAULT 0,   -- 0=未處理 1=已處理 2=失敗
  created_at        TIMESTAMPTZ   NOT NULL DEFAULT NOW()
);

COMMENT ON COLUMN raw_travel_data_template.processed_status IS '0=未處理 1=已處理 2=失敗';
COMMENT ON COLUMN raw_travel_data_template.raw_json         IS 'JSONB 格式，支援 GIN 索引';

CREATE INDEX IF NOT EXISTS idx_raw_template_keyword          ON raw_travel_data_template (keyword);
CREATE INDEX IF NOT EXISTS idx_raw_template_product_code     ON raw_travel_data_template (product_code);
CREATE INDEX IF NOT EXISTS idx_raw_template_go_date          ON raw_travel_data_template (go_date);
CREATE INDEX IF NOT EXISTS idx_raw_template_processed_status ON raw_travel_data_template (processed_status);


-- ============================================================
-- 3. 正式商品主表
-- ============================================================
CREATE TABLE IF NOT EXISTS products (
  id              BIGSERIAL     PRIMARY KEY,
  product_code    VARCHAR(50)   NOT NULL,               -- 10900 → 10999 規則已套用
  product_name    VARCHAR(500)  NOT NULL,
  keyword         VARCHAR(200)  NOT NULL,
  destination     VARCHAR(100),                         -- 由 Gemini 萃取
  duration_days   SMALLINT,
  airline         VARCHAR(100),
  is_active       BOOLEAN       NOT NULL DEFAULT TRUE,
  admin_override  BOOLEAN       NOT NULL DEFAULT FALSE,
  override_note   TEXT,
  deleted_at      TIMESTAMPTZ,                          -- Soft Delete
  created_at      TIMESTAMPTZ   NOT NULL DEFAULT NOW(),
  updated_at      TIMESTAMPTZ   NOT NULL DEFAULT NOW(),
  CONSTRAINT uk_product_code UNIQUE (product_code)
);

COMMENT ON COLUMN products.admin_override IS '管理者手動覆蓋 AI 判斷';
COMMENT ON COLUMN products.deleted_at     IS 'Soft Delete 時間戳';

CREATE INDEX IF NOT EXISTS idx_products_keyword     ON products (keyword);
CREATE INDEX IF NOT EXISTS idx_products_destination ON products (destination);
CREATE INDEX IF NOT EXISTS idx_products_is_active   ON products (is_active);
CREATE INDEX IF NOT EXISTS idx_products_deleted_at  ON products (deleted_at);

CREATE OR REPLACE TRIGGER set_products_updated_at
  BEFORE UPDATE ON products
  FOR EACH ROW EXECUTE FUNCTION trigger_set_updated_at();


-- ============================================================
-- 4. 正式價格表（每日同日期最低價 Upsert）
-- ============================================================
CREATE TABLE IF NOT EXISTS product_prices (
  id               BIGSERIAL    PRIMARY KEY,
  product_id       BIGINT       NOT NULL,
  product_code     VARCHAR(50)  NOT NULL,
  go_date          DATE         NOT NULL,
  price            INTEGER      NOT NULL,               -- 當日最低價(TWD)
  seats_available  SMALLINT     NOT NULL DEFAULT 0,
  source_table     VARCHAR(60)  NOT NULL,               -- 來源暫存表（可追溯）
  deleted_at       TIMESTAMPTZ,
  created_at       TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
  updated_at       TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
  CONSTRAINT uk_product_date UNIQUE (product_code, go_date),
  CONSTRAINT fk_price_product
    FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
);

COMMENT ON COLUMN product_prices.source_table IS '來自哪張 raw 暫存表，方便追溯';

CREATE INDEX IF NOT EXISTS idx_prices_product_id ON product_prices (product_id);
CREATE INDEX IF NOT EXISTS idx_prices_go_date    ON product_prices (go_date);
CREATE INDEX IF NOT EXISTS idx_prices_price      ON product_prices (price);
CREATE INDEX IF NOT EXISTS idx_prices_deleted_at ON product_prices (deleted_at);

CREATE OR REPLACE TRIGGER set_product_prices_updated_at
  BEFORE UPDATE ON product_prices
  FOR EACH ROW EXECUTE FUNCTION trigger_set_updated_at();


-- ============================================================
-- 5. 會員表
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
  id                  BIGSERIAL    PRIMARY KEY,
  name                VARCHAR(100) NOT NULL,
  email               VARCHAR(255) NOT NULL,
  email_verified_at   TIMESTAMPTZ,
  password            VARCHAR(255) NOT NULL,
  role                user_role    NOT NULL DEFAULT 'member',
  remember_token      VARCHAR(100),
  deleted_at          TIMESTAMPTZ,
  created_at          TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
  updated_at          TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
  CONSTRAINT uk_users_email UNIQUE (email)
);

CREATE INDEX IF NOT EXISTS idx_users_role       ON users (role);
CREATE INDEX IF NOT EXISTS idx_users_deleted_at ON users (deleted_at);

CREATE OR REPLACE TRIGGER set_users_updated_at
  BEFORE UPDATE ON users
  FOR EACH ROW EXECUTE FUNCTION trigger_set_updated_at();


-- ============================================================
-- 6. 我的最愛
-- ============================================================
CREATE TABLE IF NOT EXISTS favorites (
  id          BIGSERIAL   PRIMARY KEY,
  user_id     BIGINT      NOT NULL,
  product_id  BIGINT      NOT NULL,
  created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  CONSTRAINT uk_fav_user_product UNIQUE (user_id, product_id),
  CONSTRAINT fk_fav_user    FOREIGN KEY (user_id)    REFERENCES users    (id) ON DELETE CASCADE,
  CONSTRAINT fk_fav_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_favorites_user_id    ON favorites (user_id);
CREATE INDEX IF NOT EXISTS idx_favorites_product_id ON favorites (product_id);


-- ============================================================
-- 7. 報名訂單表（含 Race Condition 防護：FOR UPDATE SKIP LOCKED）
-- ============================================================
CREATE TABLE IF NOT EXISTS orders (
  id           BIGSERIAL      PRIMARY KEY,
  order_no     VARCHAR(30)    NOT NULL,                 -- ORD-YYYYMMDD-XXXXXX
  user_id      BIGINT         NOT NULL,
  product_id   BIGINT         NOT NULL,
  price_id     BIGINT         NOT NULL,
  go_date      DATE           NOT NULL,
  quantity     SMALLINT       NOT NULL DEFAULT 1,
  total_price  INTEGER        NOT NULL,
  status       order_status   NOT NULL DEFAULT 'pending',
  deleted_at   TIMESTAMPTZ,
  created_at   TIMESTAMPTZ    NOT NULL DEFAULT NOW(),
  updated_at   TIMESTAMPTZ    NOT NULL DEFAULT NOW(),
  CONSTRAINT uk_orders_order_no UNIQUE (order_no),
  CONSTRAINT fk_order_user    FOREIGN KEY (user_id)    REFERENCES users          (id),
  CONSTRAINT fk_order_product FOREIGN KEY (product_id) REFERENCES products       (id),
  CONSTRAINT fk_order_price   FOREIGN KEY (price_id)   REFERENCES product_prices (id)
);

COMMENT ON COLUMN orders.order_no IS 'ORD-YYYYMMDD-XXXXXX 格式';

CREATE INDEX IF NOT EXISTS idx_orders_user_id    ON orders (user_id);
CREATE INDEX IF NOT EXISTS idx_orders_product_id ON orders (product_id);
CREATE INDEX IF NOT EXISTS idx_orders_go_date    ON orders (go_date);
CREATE INDEX IF NOT EXISTS idx_orders_status     ON orders (status);
CREATE INDEX IF NOT EXISTS idx_orders_deleted_at ON orders (deleted_at);

CREATE OR REPLACE TRIGGER set_orders_updated_at
  BEFORE UPDATE ON orders
  FOR EACH ROW EXECUTE FUNCTION trigger_set_updated_at();
