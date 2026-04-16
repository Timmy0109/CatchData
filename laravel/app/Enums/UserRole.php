<?php

namespace App\Enums;

enum UserRole: int
{
    case Owner = 1;
    case Admin = 2;
    case User  = 3;

    /** 取得中文角色名稱 */
    public function label(): string
    {
        return match ($this) {
            self::Owner => '系統擁有者',
            self::Admin => '管理員',
            self::User  => '一般用戶',
        };
    }

    /** 是否具備管理員以上權限 */
    public function isAdmin(): bool
    {
        return $this->value <= self::Admin->value;
    }
}
