<?php

namespace DeptOfScrapyardRobotics\Actuators\WS281x\Enums;

enum Ws281xSpiTiming: int
{
    case CLOCK_HZ = 6_400_000;
    case SPI_ZERO = 0b11000000;
    case SPI_ONE = 0b11111000;
    case RESET_BYTES = 64;
}
