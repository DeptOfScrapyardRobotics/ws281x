<?php

namespace DeptOfScrapyardRobotics\Actuators\WS281x\Enums;

enum ColorOrder: string
{
    case GRB = 'grb';
    case RGB = 'rgb';
    case RGBW = 'rgbw';

    /**
     * @return list<int>
     */
    public function bytes(int $color): array
    {
        $red = ($color >> 16) & 0xff;
        $green = ($color >> 8) & 0xff;
        $blue = $color & 0xff;
        $white = ($color >> 24) & 0xff;

        return match ($this) {
            self::GRB => [$green, $red, $blue],
            self::RGB => [$red, $green, $blue],
            self::RGBW => [$red, $green, $blue, $white],
        };
    }
}
