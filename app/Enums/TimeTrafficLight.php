<?php

declare(strict_types=1);

namespace App\Enums;

enum TimeTrafficLight: string
{
    case Green = 'green';
    case Orange = 'orange';
    case Red = 'red';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Green => 'En tiempo',
            self::Orange => 'Atención',
            self::Red => 'Crítico',
            self::Expired => 'Vencido',
        };
    }
}
