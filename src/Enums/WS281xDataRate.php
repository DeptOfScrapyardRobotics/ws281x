<?php

namespace DeptOfScrapyardRobotics\Displays\WS281x\Enums;

/** How many bits a second the lights read: the `speed` of a wiring config. The bus runs at this times the encoding. */
enum WS281xDataRate: int
{
    /** WS2812, WS2812B, WS2813, WS2815, SK6812, and a WS2811 in its high-speed mode. */
    case KHZ_800 = 800_000;

    /** A WS2811 in its low-speed mode. */
    case KHZ_400 = 400_000;
}
