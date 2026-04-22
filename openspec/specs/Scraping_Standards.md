# Python 爬蟲與抗封鎖規範

## A. 請求偽裝 (Request Masking)
* **User-Agent (UA) 池**: 必須實作動態 UA 切換，從 `ua_list.json` 中隨機選取最新版本的主流瀏覽器字串。
* **Header 完整性**: 除了 UA，必須包含 `Accept-Language`, `Referer`, 以及 `Sec-Fetch-*` 等瀏覽器特徵標頭。

## B. 頻率控制與混淆 (Rate Limiting & Obfuscation)
* **隨機延遲**: 禁止固定頻率請求。每次 Request 之間必須加上 `random.uniform(2, 5)` 秒的隨機睡眠。
* **自動重試機制**: 使用 `tenacity` 或 `urllib3` 的重試邏輯，針對 429 (Too Many Requests) 或 503 錯誤進行指數退避 (Exponential Backoff)。

## C. 代理伺服器 (Proxy Logic)
* **動態 IP 切換**: 若單一 IP 被偵測到驗證碼 (Captcha)，系統需自動呼叫 Proxy API 更換出口 IP。
* **分佈式佈署**: 針對大規模監測，利用 Docker 容器化多個爬蟲實例，分散請求來源。

## D.  headless 瀏覽器規範 (Playwright/Selenium)
* **特徵消除**: 必須啟用 `stealth` 模式（例如 `playwright_stealth`），移除 `navigator.webdriver` 等自動化特徵標籤。
