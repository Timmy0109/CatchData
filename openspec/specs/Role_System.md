# 三層權限管理系統 (RBAC)

## 角色定義 (Roles)
1. **Owner (系統擁有者)**:
   * 權限：具備最高權限。可管理 `Admins` 帳號、調整系統全域設定、存取財務匯總數據。
2. **Admin (管理員)**:
   * 權限：管理 `Users` 帳號、審核旅遊行程發佈、手動更新供應商報價。
3. **User (一般用戶)**:
   * 權限：瀏覽旅遊產品、預約訂單、查看個人報價單。

## 技術實作規範 (Laravel)
* **Middleware**: 使用 `RoleMiddleware` 進行路由層級過濾。
* **Policy**: 針對 Resource 控制器，必須實作 `app/Policies` 以確保「資料擁有權」（例如 User 只能修改自己的訂單）。
* **Database**: `users` 表必須包含 `role` 欄位（枚舉值：1:Owner, 2:Admin, 3:User）。
