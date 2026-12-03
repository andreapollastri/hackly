<?php

namespace App\Enums;

enum Reachability: string
{
    case Reachable = 'reachable';
    case Unreachable = 'unreachable';
    case Unknown = 'unknown';

    public function label(): string
    {
        return $this->getLabel();
    }

    public function color(): string
    {
        return $this->getColor();
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Reachable => 'Reachable',
            self::Unreachable => 'Unreachable',
            self::Unknown => 'Unknown',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Reachable => 'danger',
            self::Unreachable => 'success',
            self::Unknown => 'gray',
        };
    }

    /**
     * Lucide icon name, used by the web interface.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Reachable => 'zap',
            self::Unreachable => 'shield-check',
            self::Unknown => 'circle-help',
        };
    }
}
