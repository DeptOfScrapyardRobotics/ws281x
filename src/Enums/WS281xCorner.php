<?php

namespace DeptOfScrapyardRobotics\Displays\WS281x\Enums;

/** The corner of the picture the first light sits in. */
enum WS281xCorner: int
{
    case TOP_LEFT = 0;
    case TOP_RIGHT = 1;
    case BOTTOM_LEFT = 2;
    case BOTTOM_RIGHT = 3;

    public function fromRight(): bool
    {
        return $this === self::TOP_RIGHT || $this === self::BOTTOM_RIGHT;
    }

    public function fromBottom(): bool
    {
        return $this === self::BOTTOM_LEFT || $this === self::BOTTOM_RIGHT;
    }
}
