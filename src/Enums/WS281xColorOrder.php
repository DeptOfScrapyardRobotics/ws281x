<?php

namespace DeptOfScrapyardRobotics\Displays\WS281x\Enums;

/** The order a light reads its colors in. A WS2812B reads green first; an SK6812 RGBW reads a fourth, white byte. */
enum WS281xColorOrder: int
{
    case RGB = 0;
    case RBG = 1;
    case GRB = 2;
    case GBR = 3;
    case BRG = 4;
    case BGR = 5;
    case RGBW = 6;
    case GRBW = 7;

    /** @return list<int> where each byte on the wire comes from, as places in red, green, blue, white */
    public function channels(): array
    {
        return match ($this) {
            self::RGB => [0, 1, 2],
            self::RBG => [0, 2, 1],
            self::GRB => [1, 0, 2],
            self::GBR => [1, 2, 0],
            self::BRG => [2, 0, 1],
            self::BGR => [2, 1, 0],
            self::RGBW => [0, 1, 2, 3],
            self::GRBW => [1, 0, 2, 3],
        };
    }

    public function hasWhite(): bool
    {
        return count($this->channels()) === 4;
    }
}
