<?php

declare(strict_types=1);

namespace App\Enums;

enum WorkGroupRole: string
{
    case Leader = 'leader';
    case Member = 'member';

    public function label(): string
    {
        return match ($this) {
            self::Leader => 'Líder',
            self::Member => 'Miembro',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
