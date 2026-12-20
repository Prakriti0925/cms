<?php

namespace App\Core\Enums;

enum Role: string
{
    case Administrator = 'administrator';
    case Editor = 'editor';
    case Author = 'author';

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrator',
            self::Editor => 'Editor',
            self::Author => 'Author',
        };
    }

    public function canAccessAdmin(): bool
    {
        return true;
    }

    public function canManageUsers(): bool
    {
        return $this === self::Administrator;
    }

    public function canPublish(): bool
    {
        return in_array($this, [self::Administrator, self::Editor], true);
    }

    public function canManageMenus(): bool
    {
        return in_array($this, [self::Administrator, self::Editor], true);
    }

    public function canViewAuditLogs(): bool
    {
        return $this === self::Administrator;
    }
}
