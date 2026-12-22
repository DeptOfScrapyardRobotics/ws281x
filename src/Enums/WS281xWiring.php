<?php

namespace DeptOfScrapyardRobotics\Displays\WS281x\Enums;

/** How the string of lights runs across a grid, starting from its corner. */
enum WS281xWiring: int
{
    /** Row after row, every row in the same direction. */
    case ROWS = 0;

    /** Row after row, each row back the way the last one came. */
    case SERPENTINE_ROWS = 1;

    /** Column after column, every column in the same direction. */
    case COLUMNS = 2;

    /** Column after column, each column back the way the last one came. */
    case SERPENTINE_COLUMNS = 3;

    public function byColumns(): bool
    {
        return $this === self::COLUMNS || $this === self::SERPENTINE_COLUMNS;
    }

    public function turnsBack(): bool
    {
        return $this === self::SERPENTINE_ROWS || $this === self::SERPENTINE_COLUMNS;
    }
}
