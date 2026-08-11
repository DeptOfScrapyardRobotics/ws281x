<?php

namespace DeptOfScrapyardRobotics\Actuators\WS281x;

use Waveforms\Contracts\Actuation\ActuatorException;

class WS281xException extends ActuatorException
{
    public static function transportMissingProtocol(): static
    {
        return new static('WS281x LEDs require an SPI capable connection.');
    }

    public static function invalidPixelCount(int $count): static
    {
        return new static("Pixel count must be positive, got [{$count}].");
    }

    public static function invalidPixel(int $pixel, int $count): static
    {
        return new static("Pixel [{$pixel}] is outside the shape's [{$count}] pixels.");
    }

    public static function invalidBrightness(float $brightness): static
    {
        return new static("Brightness must be between 0.0 and 1.0, got [{$brightness}].");
    }

    public static function invalidColorChannel(int $channel): static
    {
        return new static("Color channels must be 0-255, got [{$channel}].");
    }

    public static function invalidColorArguments(): static
    {
        return new static('Provide either one packed color or complete red, green, blue channels.');
    }

    public static function invalidGridDimensions(int $columns, int $rows): static
    {
        return new static("Grid dimensions [{$columns}x{$rows}] must be positive.");
    }
}
