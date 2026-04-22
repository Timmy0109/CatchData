# 技術棧規範手冊 Tech Stack Standards

> **版本**: v1.0 &nbsp;|&nbsp; **適用範圍**: 全體開發成員 &nbsp;|&nbsp; **強制等級**: 必須遵守

---

## 目錄

1. [後端規範 — Laravel / PHP](#1-後端規範--laravel--php)
2. [前端規範 — Vue 3 / Vuetify](#2-前端規範--vue-3--vuetify)
3. [自動化規範 — Python](#3-自動化規範--python)
4. [基礎設施規範 — Docker](#4-基礎設施規範--docker)
5. [版本控制規範 — Git Flow](#5-版本控制規範--git-flow)
6. [CI/CD 流程 & Code Review 清單](#6-cicd-流程--code-review-清單)

---

## 1. 後端規範 — Laravel / PHP

### 1.1 PSR-12 編碼標準（強制）

所有 PHP 程式碼必須 100% 符合 PSR-12，並透過 CI/CD 自動化檢查。

| 規範項目 | 要求說明 |
|---|---|
| 縮排 | 使用 4 個空格，**禁止 Tab 字元** |
| 行長度上限 | 軟限制 120 字元；超過 120 強制換行 |
| 類別命名 | `StudlyCase`（PascalCase） |
| 方法 / 函式命名 | `camelCase`，動詞開頭（`getUser`、`createOrder`） |
| 常數命名 | `UPPER_SNAKE_CASE` |
| 屬性命名 | `camelCase`；禁止單字母變數（除迴圈 `$i`） |
| namespace | 與目錄結構完全對應，遵循 PSR-4 autoload |
| Use 宣告 | 每行一個 `use`，分組排列（PHP core → 第三方 → 自有） |
| 花括號位置 | 類別與方法：下一行；控制結構：同一行 |
| 可見性宣告 | 所有屬性與方法必須明確宣告 `public` / `protected` / `private` |

**強制工具 — `composer.json`**

```json
{
  "require-dev": {
    "squizlabs/php_codesniffer": "^3.7",
    "phpstan/phpstan": "^1.10",
    "larastan/larastan": "^2.0"
  },
  "scripts": {
    "lint":    "phpcs --standard=PSR12 app/ database/ tests/",
    "analyse": "phpstan analyse --level=8 app/"
  }
}
```

---

### 1.2 目錄結構規範

> ⚠️ **禁止在 Controller 中寫商業邏輯**

```
app/
├── Http/
│   ├── Controllers/       # 僅負責 HTTP 輸入輸出，禁止含業務邏輯
│   ├── Requests/          # 所有輸入驗證用 FormRequest，每個端點一個
│   ├── Resources/         # API 輸出統一用 JsonResource / ResourceCollection
│   └── Middleware/        # 只做橫切關注點（auth、log、throttle）
├── Services/              # 商業邏輯層，每個 Domain 一個 Service
├── Repositories/          # 資料存取層（可選，大型專案必用）
├── Models/                # Eloquent Model，禁止含 Service 邏輯
├── Events/ + Listeners/   # 事件驅動解耦
├── Jobs/                  # Queue 非同步工作
├── Exceptions/            # 自訂例外類別
└── Enums/                 # PHP 8.1 Enum 取代 const 魔法字串
```

---

### 1.3 Service Pattern 嚴格規範

Controller 與 Service 之間的職責劃分是本專案最高優先規範。

| ✅ DO（應做） | ❌ DON'T（禁止） |
|---|---|
| Controller 只調用 Service，最多 10 行邏輯 | Controller 中直接操作 Eloquent Model |
| Service 透過建構子注入依賴（DI） | Service 之間互相直接 `new`（請用 DI） |
| Service 方法回傳 DTO 或 Model | 在 Model 的 `boot()` 中藏商業邏輯 |
| 複雜查詢封裝在 Repository 層 | 把驗證邏輯寫在 Controller 方法內 |
| 使用 interface 定義 Repository 合約 | 用 `static` 方法繞過依賴注入 |

**Service 標準結構**

```php
<?php

namespace App\Services;

use App\Models\Order;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Events\OrderCreated;

final class OrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orderRepo,
    ) {}

    public function createOrder(array $data): Order
    {
        $order = $this->orderRepo->create($data);
        event(new OrderCreated($order));
        return $order;
    }
}
```

---

### 1.4 Form Request 驗證規範

每個 Controller 動作必須對應一個專屬 `FormRequest`。**禁止使用 `$request->validate()` 在 Controller 內驗證。**

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        // 明確授權邏輯，禁止直接 return true
        return $this->user()->can('create', Order::class);
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity'   => ['required', 'integer', 'min:1', 'max:999'],
            'note'       => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.exists' => '商品不存在或已下架',
        ];
    }
}
```

---

### 1.5 API Token 安全規範

| 規範項目 | 要求說明 |
|---|---|
| 認證機制 | 使用 Laravel Sanctum（SPA）或 Passport（OAuth2）；**禁止自造 Token** |
| Token 存放 | SPA 用 `HttpOnly Cookie`；Mobile API 用 `Bearer Header` |
| Token 輪換 | 敏感操作後強制重新簽發，有效期最長 24 小時 |
| Rate Limiting | 所有 API 路由加 `throttle` middleware，預設 60/min/user |
| CORS | `config/cors.php` 明確白名單，**禁止 `*` 通配** |
| 輸入過濾 | 透過 FormRequest + Eloquent Mass Assignment 保護（`$fillable`） |
| SQL Injection | 全面使用 Eloquent 或 Query Builder；**禁止 `DB::statement` 拼接字串** |
| XSS 防護 | Blade `{{ }}` 自動 `htmlspecialchars`；API 回傳使用 `JsonResource` |

---

### 1.6 資料庫遷移規範

> ⚠️ **嚴禁直接在資料庫手動 `ALTER TABLE`，每次變更必須透過 Migration**

| 規範項目 | 要求說明 |
|---|---|
| 命名格式 | `create_users_table` / `add_status_to_orders_table` |
| 外鍵 | 必須建立 foreign key constraint 並明確 `onDelete` 行為 |
| 索引 | 所有 `where` / `order by` 欄位必須加索引（由 DBA 審查） |
| 回滾 | 每個 migration 必須實作 `down()` 方法 |
| Seeder | 生產環境 Seeder 與測試 Seeder 分離，禁止混用 |

---

### 1.7 測試規範（PHPUnit）

**測試覆蓋率目標：核心 Service 層 ≥ 90%、Controller 層 ≥ 70%、整體 ≥ 80%**

| 規範項目 | 要求說明 |
|---|---|
| 測試分類 | Unit Test（Service/Repository）+ Feature Test（API 端點） |
| 命名規則 | `test_it_creates_order_when_stock_available`（Snake Case 描述行為） |
| 資料庫 | 使用 `RefreshDatabase` trait；禁止測試污染生產資料 |
| Mock | 外部 API / Mail / Queue 必須 Mock，不允許真實呼叫 |
| Assert | 每個測試至少一個 assert；**禁止空測試（無 assert）** |
| CI 整合 | PR 合併前必須通過所有測試；失敗禁止合併 |

> ⚠️ **所有 PR 必須附帶對應的測試。無測試的功能 PR 將被拒絕合併。**

---

## 2. 前端規範 — Vue 3 / Vuetify

### 2.1 Vue 3 SFC 嚴格結構規範

所有組件必須使用 `<script setup>` 語法搭配 TypeScript，並依照以下固定順序排列：

```vue
<script setup lang="ts">
// 1. import（按類型分組）
import { ref, computed, onMounted } from 'vue'
import { useRouter }               from 'vue-router'
import { useOrderStore }           from '@/stores/order'
import UserAvatar                  from '@/components/UserAvatar.vue'
import type { Order }              from '@/types/order'

// 2. Props & Emits（型別明確）
const props = defineProps<{ orderId: number; readonly?: boolean }>()
const emit  = defineEmits<{ (e: 'update', val: Order): void }>()

// 3. Store / Router / Composable
const orderStore = useOrderStore()
const router      = useRouter()

// 4. Reactive state
const loading = ref(false)
const order   = ref<Order | null>(null)

// 5. Computed
const isEditable = computed(() => !props.readonly && order.value?.status === 'draft')

// 6. Methods
async function fetchOrder() { /* ... */ }

// 7. Lifecycle
onMounted(fetchOrder)
</script>

<template>
  <!-- 根元素只能有一個 -->
</template>

<style scoped>
/* 只寫組件專屬樣式，全域樣式放 assets/styles/ */
</style>
```

---

### 2.2 命名規範

| 規範項目 | 要求說明 |
|---|---|
| 組件檔名 | `PascalCase`：`UserProfileCard.vue` |
| 頁面組件 | `Pages/` 目錄，命名對應路由：`OrderListPage.vue` |
| props | `camelCase`；在 template 中使用 `kebab-case` |
| emit 事件名 | `camelCase`：`update:modelValue`、`submit-form` |
| Composable | `use` 開頭：`useAuth`、`useOrderList` |
| Pinia Store | `use` + 功能 + `Store`：`useCartStore` |
| CSS class | BEM 命名：`.order-card__title--active` |
| 常數 | `UPPER_SNAKE_CASE`，放 `constants/` 目錄 |

---

### 2.3 組件分類標準

| 類型 | 路徑 | 說明 |
|---|---|---|
| Base Components | `resources/js/Components/Base/` | 純 UI，無業務邏輯，Props 驅動 |
| Domain Components | `resources/js/Components/{Domain}/` | 帶業務邏輯的複合組件 |
| Layout Components | `resources/js/Layouts/` | `AppLayout`、`AuthLayout` |
| Page Components | `resources/js/Pages/` | 對應路由，只組裝 Domain Components |
| Composables | `resources/js/composables/` | 可複用邏輯，**必須有單元測試** |

---

### 2.4 Pinia 狀態管理規範

所有跨組件共享狀態必須透過 Pinia。**禁止使用 `provide/inject` 傳遞業務狀態，禁止全域 `window` 掛載。**

```typescript
// stores/order.ts
import { defineStore } from 'pinia'
import { orderApi }    from '@/api/order'
import type { Order }  from '@/types/order'

export const useOrderStore = defineStore('order', () => {
  // State
  const orders  = ref<Order[]>([])
  const loading = ref(false)
  const error   = ref<string | null>(null)

  // Getters
  const pendingOrders = computed(() =>
    orders.value.filter(o => o.status === 'pending')
  )

  // Actions（async 必須 try/catch）
  async function fetchOrders() {
    loading.value = true
    try {
      orders.value = await orderApi.list()
    } catch (e) {
      error.value = '載入失敗，請稍後再試'
    } finally {
      loading.value = false
    }
  }

  return { orders, loading, error, pendingOrders, fetchOrders }
})
```

---

### 2.5 Vuetify 使用規範

| 規範項目 | 要求說明 |
|---|---|
| 主題設定 | 統一在 `plugins/vuetify.ts` 定義 theme，**禁止組件內寫 inline color** |
| 間距 | 使用 Vuetify spacing class（`ma-4`、`px-6`），禁止 `margin/padding` inline style |
| 斷點響應 | 使用 `v-col cols="12" sm="6" md="4"` 響應式欄位 |
| 表單驗證 | 使用 `v-form` + `rules` prop，不使用 vuelidate / yup 混用 |
| 圖示 | 統一使用 `mdi` 圖示集，**禁止混用其他 icon library** |
| Loading 狀態 | 所有非同步操作用 `v-progress-linear` 或 `:loading` prop |
| Dialog | 全域 Dialog 透過 Pinia Store 控制開關 |
| 顏色語義 | `error`=紅、`success`=綠、`warning`=橘、`info`=藍；**禁止直接使用 hex color** |

---

### 2.6 TypeScript 嚴格模式

**`tsconfig.json` 強制設定：**

```json
{
  "compilerOptions": {
    "strict": true,
    "noImplicitAny": true,
    "strictNullChecks": true,
    "noUnusedLocals": true,
    "noUnusedParameters": true,
    "exactOptionalPropertyTypes": true
  }
}
```

| ✅ DO（應做） | ❌ DON'T（禁止） |
|---|---|
| `const user = ref<User \| null>(null)` | `const user = ref<any>(null)` |
| `function getPrice(item: CartItem): number` | `function getPrice(item): any` |
| `async function fetch(): Promise<Order[]>` | `// @ts-ignore` — 禁止忽略型別錯誤 |
| `import type { User } from '@/types/user'` | `const data: Object = await api.get()` |

---

### 2.7 前端測試規範（Vitest）

| 規範項目 | 要求說明 |
|---|---|
| 單元測試 | Composable、Pinia Store、工具函式必須有測試 |
| 組件測試 | 使用 `@vue/test-utils` mount，測試 Props/Emits/Slot 行為 |
| 覆蓋率目標 | Composable ≥ 85%；Store ≥ 80%；Utils 100% |
| E2E 測試 | 核心流程（登入、下單、結帳）使用 Playwright |
| Mock API | 使用 MSW（Mock Service Worker）mock API 回應 |

---

## 3. 自動化規範 — Python

### 3.1 Python 版本與環境規範

| 規範項目 | 要求說明 |
|---|---|
| Python 版本 | 強制使用 **Python 3.11+**；禁止 3.8 以下 |
| 虛擬環境 | 每個服務獨立 venv 或 Docker 容器；禁止使用系統 Python 直接安裝 |
| 依賴管理 | `requirements.txt` 鎖定版本（`==` 不用 `>=`）；建議使用 `pip-compile` |
| 設定管理 | 所有設定透過環境變數，用 `python-dotenv` 讀取；**禁止 hardcode** |
| 型別標注 | 所有函式必須加 type hints（Python 3.10+ 使用 `X \| Y` 語法） |

---

### 3.2 PEP 8 + 嚴格 Linting 規範

```
# requirements-dev.txt
black==24.3.0          # 格式化（不討論，直接套）
isort==5.13.2          # import 排序
flake8==7.0.0          # 風格檢查
mypy==1.9.0            # 靜態型別檢查
pylint==3.1.0          # 深層語意檢查
bandit==1.7.8          # 安全性掃描
```

**Makefile 統一執行指令：**

```makefile
lint:
	black --check . && isort --check . && flake8 .

type:
	mypy src/

sec:
	bandit -r src/ -ll

test:
	pytest --cov=src --cov-fail-under=80 -v
```

| 規範項目 | 要求說明 |
|---|---|
| 縮排 | 4 個空格（black 自動處理） |
| 行長度 | 最大 88 字元（black 預設） |
| 命名 - 函式 | `snake_case`，動詞開頭：`parse_order_data()` |
| 命名 - 類別 | `PascalCase`：`OrderProcessor` |
| 命名 - 常數 | `UPPER_SNAKE_CASE`：`MAX_RETRY_COUNT = 3` |
| 命名 - 私有 | `_` 前綴：`_internal_helper()` |
| Docstring | 所有 public 函式必須有 **Google-style docstring** |
| Magic Number | **禁止**，一律用命名常數取代 |

---

### 3.3 模組結構規範

```
python_service/
├── src/
│   ├── __init__.py
│   ├── main.py            # 入口點
│   ├── config.py          # 環境變數讀取（pydantic BaseSettings）
│   ├── models/            # Pydantic data models / dataclasses
│   ├── services/          # 商業邏輯
│   ├── repositories/      # 資料存取（DB / File / API）
│   ├── utils/             # 純函式工具
│   └── exceptions.py      # 自訂例外
├── tests/
│   ├── unit/              # pytest 單元測試
│   └── integration/       # 整合測試
├── requirements.txt
├── requirements-dev.txt
├── Makefile
└── Dockerfile
```

---

### 3.4 Laravel 整合規範

| 整合模式 | 適用場景 | 說明 |
|---|---|---|
| Laravel Process（同步） | 短時間（< 5s）腳本 | 使用 `Process::run('python3 script.py --input=...')`；**禁止 `shell_exec` / `exec`** |
| Redis Queue（非同步） | 長時間任務 | Laravel dispatch Job → Redis → Python 監聽 Queue 執行 |
| 資料傳遞格式 | 全部 | 統一使用 JSON；Python 輸出至 stdout，Laravel 解析；**禁止 CSV 拼接** |
| 錯誤處理 | 全部 | Python 非零 exit code → Laravel 捕捉並記錄至 Log；例外統一輸出 stderr |
| 環境隔離 | 全部 | Python 在獨立 Docker 容器執行，不共用 PHP 容器 filesystem |

---

### 3.5 例外處理與 Logging 規範

> ⚠️ **禁止裸 `except`，所有例外必須被明確處理**

```python
import logging
import sys
from src.exceptions import ProcessingError

logger = logging.getLogger(__name__)


def process_data(payload: dict) -> dict:
    """Process incoming order payload.

    Args:
        payload: Raw order data from Laravel.

    Returns:
        Processed result dict.

    Raises:
        ProcessingError: When payload is invalid.
    """
    try:
        result = _transform(payload)
        logger.info('Processed order %s', payload.get('id'))
        return result
    except KeyError as e:
        logger.error('Missing field: %s', e)
        raise ProcessingError(f'Missing required field: {e}') from e
    except Exception as e:
        logger.critical('Unexpected error: %s', e, exc_info=True)
        sys.exit(1)   # 非零 exit code 通知 Laravel
```

---

### 3.6 Python 測試規範（pytest）

| 規範項目 | 要求說明 |
|---|---|
| 框架 | `pytest` + `pytest-cov`；**禁止使用 `unittest`** |
| 覆蓋率目標 | Services ≥ 90%；Utils 100%；整體 ≥ 80% |
| Fixture | 共用 fixture 放 `conftest.py`；按模組劃分 conftest |
| Mock | 使用 `unittest.mock.patch` 或 `pytest-mock`；禁止測試真實外部服務 |
| 參數化 | `@pytest.mark.parametrize` 取代重複測試案例 |
| 命名規則 | `test_it_raises_when_input_is_empty`（動詞描述行為） |
| CI 執行 | `pytest --cov=src --cov-fail-under=80 -v` |

---

## 4. 基礎設施規範 — Docker

### 4.1 容器架構規範

| 容器 | 說明 |
|---|---|
| `php-fpm` | PHP 8.2-fpm-alpine；不開放對外 port；只與 nginx 透過 Unix socket 通訊 |
| `nginx` | 1.25-alpine；對外 80/443；設定 gzip / rate_limit / security headers |
| `db` (MySQL/PgSQL) | 8.0 / 16-alpine；資料持久化掛載 named volume；**禁止用 `latest` tag** |
| `redis` | 7.2-alpine；開啟 AOF 持久化；設定 `maxmemory-policy allkeys-lru` |
| `python` | 3.11-slim；獨立 venv；只透過 Redis / HTTP 與 PHP 通訊 |
| `queue-worker` | 與 php-fpm 相同 image；執行 `php artisan queue:work` |
| `scheduler` | 與 php-fpm 相同 image；執行 `php artisan schedule:run`（1 分鐘 cron） |

---

### 4.2 Dockerfile 撰寫規範

| ✅ DO（應做） | ❌ DON'T（禁止） |
|---|---|
| 使用固定版本 tag（`php:8.2.18-fpm-alpine`） | 使用 `latest` tag（不可預測版本） |
| Multi-stage build 分離 builder / runtime | 在 production image 安裝 dev 工具 |
| 以非 root 用戶執行服務（`USER appuser`） | 以 root 用戶執行服務 |
| 使用 `.dockerignore` 排除不必要檔案 | `COPY . .` 複製整個目錄含 `.git` |
| `COPY --chown` 明確設定檔案擁有者 | 硬寫 secret 在 Dockerfile 裡 |
| 每個 `RUN` 以 `&&` 串接，減少層數 | 每個安裝指令獨立 `RUN`（增加層數） |

**PHP-FPM 標準 Dockerfile：**

```dockerfile
FROM php:8.2.18-fpm-alpine AS base

RUN apk add --no-cache \
        libpng-dev zip unzip \
    && docker-php-ext-install pdo_mysql bcmath gd \
    && adduser -D -u 1000 appuser

FROM base AS builder
COPY --chown=appuser:appuser composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction

FROM base AS runtime
COPY --from=builder /var/www/html/vendor ./vendor
COPY --chown=appuser:appuser . .
USER appuser
CMD ["php-fpm"]
```

---

### 4.3 docker-compose 環境管理

| 規範項目 | 要求說明 |
|---|---|
| 檔案分離 | `docker-compose.yml`（base）+ `docker-compose.override.yml`（dev）+ `docker-compose.prod.yml` |
| Secrets | 所有敏感資訊透過 `.env` 注入，`.env` 列入 `.gitignore`；提供 `.env.example` |
| Network | 建立專屬 bridge network，禁止所有容器直接暴露 port 給外部 |
| Health Check | 所有服務必須設定 `healthcheck`；db / redis 就緒前 php-fpm 不啟動 |
| Log 輸出 | 所有容器 log driver 統一為 `json-file`，限制 `max-size: 10m` / `max-file: 3` |
| Volume 命名 | 使用 named volume（`myapp_mysql_data`），禁止 bind mount 到容器內部 |

---

### 4.4 安全性強制要求

| 規範項目 | 要求說明 |
|---|---|
| 映像掃描 | CI/CD 中執行 `trivy image scan`；CRITICAL / HIGH 漏洞**禁止上線** |
| Read-only FS | Production 容器設定 `read_only: true`，只允許 `/tmp` 寫入 |
| Resource Limit | 每個容器設定 `mem_limit` / `cpus`；防止單一容器耗盡資源 |
| Capability | `docker-compose` 加 `cap_drop: [ALL]`，只加回需要的 cap |
| seccomp | 使用 default seccomp profile；**禁止 `privileged: true`** |

---

## 5. 版本控制規範 — Git Flow

### 5.1 分支策略

| 分支 | 說明 |
|---|---|
| `main` | 永遠可部署；只接受來自 `release/*` 或 `hotfix/*` 的 Merge；設 branch protection |
| `develop` | 整合分支；所有 `feature/*` 合入此處；**禁止直接 push** |
| `feature/*` | 從 `develop` 切出；命名：`feature/JIRA-123-add-order-api`；完成後 Merge 回 develop |
| `release/*` | 從 `develop` 切出；命名：`release/1.2.0`；只允許 bug fix + 版本號更新 |
| `hotfix/*` | 從 `main` 切出；命名：`hotfix/fix-payment-crash`；完成後 Merge 到 main + develop |
| `chore/*` | 基礎設施、依賴更新等非功能改動 |

---

### 5.2 Commit Message 規範（Conventional Commits）

```
# 格式
<type>(<scope>): <subject>

# type 清單
feat      - 新功能
fix       - Bug 修復
docs      - 文件更新
style     - 格式調整（不影響邏輯）
refactor  - 重構（不是新功能也不是 bug fix）
test      - 測試新增/修改
chore     - 建構工具、依賴更新
perf      - 效能優化
ci        - CI/CD 設定修改
```

**✅ 正確範例：**
```
feat(order): add bulk order creation endpoint
fix(auth): refresh token not invalidated on logout
test(user): add unit tests for UserService
perf(query): add index to orders.status column
```

**❌ 錯誤範例（禁止）：**
```
fixed bug
update code
WIP
asdfgh
```

---

### 5.3 Pull Request 規範

| 規範項目 | 要求說明 |
|---|---|
| PR 大小 | 單一 PR 修改不超過 **400 行**（不含測試）；超過則拆分 |
| 描述模板 | 必填：What / Why / How / Testing；使用 PR Template |
| Reviewer | 至少 1 名 Code Review 通過；涉及 DB Schema 需 DBA 審查 |
| CI 狀態 | 所有 CI check（lint / test / build）通過才能 Merge |
| Squash Merge | `feature → develop` 使用 Squash Merge；保持 develop 歷史清晰 |
| 禁止 force push | 任何 protected branch **禁止** `git push --force` |
| 過期 PR | 超過 2 週無更新的 PR 自動標記 stale 並通知作者 |

**PR Template（`.github/pull_request_template.md`）：**

```markdown
## What
<!-- 這個 PR 做了什麼？ -->

## Why
<!-- 為什麼要做這個改動？ -->

## How
<!-- 如何實作？有無特別需要注意的地方？ -->

## Testing
- [ ] 已新增 / 更新單元測試
- [ ] 已在本地環境測試
- [ ] 已確認不影響現有功能

## Checklist
- [ ] 符合 PSR-12 / ESLint 規範
- [ ] 無 console.log / dd() 殘留
- [ ] 無 hardcode 設定值
- [ ] Migration 有 down() 方法
```

---

### 5.4 Git Hooks 自動化（Husky）

```bash
# .husky/pre-commit
npx lint-staged

# .husky/commit-msg
npx --no -- commitlint --edit $1
```

```json
// package.json
{
  "lint-staged": {
    "*.php":       ["composer lint", "composer analyse"],
    "*.{ts,vue}":  ["eslint --fix", "prettier --write"],
    "*.py":        ["black", "isort", "flake8"]
  }
}
```

---

### 5.5 版本標籤（Semantic Versioning）

| 規範項目 | 要求說明 |
|---|---|
| 格式 | `vMAJOR.MINOR.PATCH`（e.g. `v1.4.2`） |
| MAJOR | 不相容的 API 變更 |
| MINOR | 向下相容的新功能 |
| PATCH | 向下相容的 Bug 修復 |
| Tag 時機 | `release/*` 分支 Merge 到 `main` 後立即打 annotated tag |
| CHANGELOG | 透過 `conventional-changelog` 自動生成，隨 tag 更新 |

---

## 6. CI/CD 流程 & Code Review 清單

### 6.1 CI Pipeline 強制步驟

> ⚠️ **每個 PR 必須通過以下所有步驟，任一失敗禁止合併**

| # | 步驟 | 工具 / 指令 | 失敗處置 |
|---|---|---|---|
| 1 | PHP Lint | `phpcs --standard=PSR12` | 禁止合併 |
| 2 | PHP Static Analysis | `phpstan analyse --level=8` | 禁止合併 |
| 3 | PHP Test | `phpunit --coverage-min=80` | 禁止合併 |
| 4 | TypeScript Lint | `eslint . && tsc --noEmit` | 禁止合併 |
| 5 | Frontend Test | `vitest run --coverage` | 禁止合併 |
| 6 | Python Lint | `black --check && flake8 && mypy` | 禁止合併 |
| 7 | Python Test | `pytest --cov-fail-under=80` | 禁止合併 |
| 8 | Security Scan | `bandit -r src && trivy image` | CRITICAL → 禁止合併 |
| 9 | Docker Build | `docker build --no-cache` | 禁止合併 |
| 10 | E2E Smoke | `playwright test --project=chromium` | 警告 + 通知 |

---

### 6.2 Code Review 清單

Reviewer 必須逐項確認以下項目，方可 Approve：

| 類別 | 審查項目 | 說明 |
|---|---|---|
| 架構 | Controller 是否含業務邏輯 | Controller 只應呼叫 Service，不得含 if 業務判斷 |
| 架構 | Service 是否單一職責 | 一個 Service 方法只做一件事 |
| 安全 | 輸入是否經過 FormRequest 驗證 | 所有 Controller 動作必須有對應的 FormRequest |
| 安全 | 是否有 SQL Injection 風險 | 禁止字串拼接 SQL，必須使用 Query Builder / Eloquent |
| 安全 | 敏感資料是否明文記錄 | Log 禁止記錄密碼、Token、信用卡號 |
| 效能 | 是否有 N+1 Query 問題 | Eloquent 關聯必須使用 `with()` Eager Loading |
| 效能 | 大量查詢是否有分頁 | 列表 API 必須有 pagination，禁止 `->get()` 無限撈取 |
| 測試 | 新功能是否有對應測試 | 功能 PR 必須附帶 Feature / Unit Test |
| 測試 | 測試是否覆蓋邊界條件 | 包含空值、極限值、錯誤情況 |
| 前端 | 是否有 `any` 型別 | TypeScript 禁止 `any`，使用明確型別 |
| 前端 | 組件是否有過度依賴 | 組件 Props 超過 8 個需考慮重構 |
| Git | Commit message 是否符合規範 | 必須符合 Conventional Commits 格式 |

---

> **此文件為強制性規範，所有團隊成員必須閱讀並確認。違反規範的 PR 將不予合併。**
> 如需修訂，請提交 RFC（Request for Comments）並由技術負責人審核。
