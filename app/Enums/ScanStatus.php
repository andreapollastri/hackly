<?php

namespace App\Enums;

enum ScanStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Queued',
            self::Running => 'Running',
            self::Completed => 'Completed',
            self::Failed => 'Failed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Running => 'info',
            self::Completed => 'success',
            self::Failed => 'danger',
            self::Cancelled => 'warning',
        };
    }

    /**
     * Lucide icon name, used by the web interface.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'clock',
            self::Running => 'loader',
            self::Completed => 'circle-check',
            self::Failed => 'circle-x',
            self::Cancelled => 'ban',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Pending, self::Running], true);
    }

    /**
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::Pending, self::Running];
    }
}
