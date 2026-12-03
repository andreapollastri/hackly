<?php

namespace App\Enums;

enum FindingStatus: string
{
    case Open = 'open';
    case Ack = 'ack';
    case Fixed = 'fixed';
    case FalsePositive = 'false_positive';

    public function getLabel(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Ack => 'Acknowledged',
            self::Fixed => 'Fixed',
            self::FalsePositive => 'False positive',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Open => 'danger',
            self::Ack => 'warning',
            self::Fixed => 'success',
            self::FalsePositive => 'gray',
        };
    }

    /**
     * Lucide icon name, used by the web interface.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Open => 'circle-alert',
            self::Ack => 'eye',
            self::Fixed => 'circle-check',
            self::FalsePositive => 'ban',
        };
    }
}
