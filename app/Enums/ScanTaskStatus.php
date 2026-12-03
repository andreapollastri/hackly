<?php

namespace App\Enums;

enum ScanTaskStatus: string
{
    case Pending = 'pending';
    case Queued = 'queued';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
    case Skipped = 'skipped';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending, self::Queued => 'gray',
            self::Running => 'info',
            self::Completed => 'success',
            self::Failed => 'danger',
            self::Skipped => 'warning',
        };
    }

    /**
     * Lucide icon name, used by the web interface.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Pending, self::Queued => 'clock',
            self::Running => 'loader',
            self::Completed => 'circle-check',
            self::Failed => 'circle-x',
            self::Skipped => 'circle-minus',
        };
    }

    public function isFinished(): bool
    {
        return in_array($this, self::finished(), true);
    }

    /**
     * @return list<self>
     */
    public static function finished(): array
    {
        return [self::Completed, self::Failed, self::Skipped];
    }
}
