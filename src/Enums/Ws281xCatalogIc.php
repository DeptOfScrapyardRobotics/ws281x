<?php

namespace DeptOfScrapyardRobotics\Actuators\WS281x\Enums;

enum Ws281xCatalogIc: string
{
    case STRIP = 'ws281x-strip';
    case JEWEL = 'ws281x-jewel';
    case RING = 'ws281x-ring';
    case GRID = 'ws281x-grid';

    /**
     * @return list<string>
     */
    public static function slugs(): array
    {
        return array_map(
            static fn (self $case): string => $case->value,
            self::cases(),
        );
    }
}
