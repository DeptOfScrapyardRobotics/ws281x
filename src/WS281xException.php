<?php

namespace DeptOfScrapyardRobotics\Displays\WS281x;

use GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException;
use Throwable;

class WS281xException extends CircuitException
{
    public static function notConnected(string $protocol, string $driver, string|int $device): static
    {
        return new static("The lights could not get a {$protocol} connection from driver [{$driver}] on device [{$device}].");
    }

    public static function invalidSpiMode(int $mode): static
    {
        return new static("SPI mode {$mode} does not exist; use 0 to 3.");
    }

    public static function invalidDataRate(int $bits_a_second): static
    {
        return new static("The lights' data rate {$bits_a_second} must be at least 1 bit a second.");
    }

    public static function invalidClock(int $hz): static
    {
        return new static("The lights' bus clock {$hz} Hz must be at least 1 Hz.");
    }

    public static function wrongSpiMode(string|int $device, int $bus_mode, int $mode): static
    {
        return new static("SPI bus [{$device}] runs in mode {$bus_mode}; these lights are configured for mode {$mode}.");
    }

    public static function wrongBitOrder(string|int $device): static
    {
        return new static("SPI bus [{$device}] sends the low bit of a byte first; the lights are drawn high bit first.");
    }

    public static function writeFailed(): static
    {
        return new static('The lights write failed: the bus did not take the frame. Check the SPI device and its permissions.');
    }

    public static function busCannotSend(string $bus, Throwable $previous): static
    {
        return new static("The lights cannot send this on their bus [{$bus}]: {$previous->getMessage()}", previous: $previous);
    }

    public static function wholeFrameOnly(int $x, int $y, int $width, int $height): static
    {
        return new static("The lights take a whole picture at a time, and were given {$width}×{$height} at ({$x}, {$y}).");
    }

    public static function wrongByteCount(int $expected, int $given): static
    {
        return new static("The lights need {$expected} bytes for their picture, three a pixel, and were given {$given}.");
    }

    public static function cannotReadMemory(): static
    {
        return new static('The lights read a picture in memory through ext-posi, and it is not loaded.');
    }

    public static function emptySpan(int $length): static
    {
        return new static("A span of a picture must hold at least one byte, and was given {$length}.");
    }

    public static function noWhiteChannel(): static
    {
        return new static('These lights have no white channel: their color order names three colors.');
    }

    public static function lightNotOnString(int $light, int $count): static
    {
        $last = $count - 1;

        return new static("Light {$light} is not on the string: its lights are 0 to {$last}.");
    }

    public static function noLightAt(int $x, int $y): static
    {
        return new static("There is no light at ({$x}, {$y}).");
    }

    public static function noLights(): static
    {
        return new static('A map of lights must place at least one.');
    }

    public static function lightHasNoPlace(int $light): static
    {
        return new static("Light {$light} of the map needs its column and row as two whole numbers.");
    }

    public static function lightOutsidePicture(int $light, int $x, int $y, int $width, int $height): static
    {
        return new static("Light {$light} of the map sits at ({$x}, {$y}), outside the {$width}×{$height} picture.");
    }

    public static function placeTakenTwice(int $light, int $x, int $y): static
    {
        return new static("Light {$light} of the map sits at ({$x}, {$y}), where another light already is.");
    }

    public static function invalidGamma(float $gamma): static
    {
        return new static("The lights' gamma {$gamma} must be above 0.");
    }

    /** @throws static when $value is outside $least to $most */
    public static function ensureBetween(string $what, int $value, int $least, int $most): void
    {
        if ($value < $least || $value > $most) {
            throw new static("The lights' {$what} {$value} is outside {$least} to {$most}.");
        }
    }

    public static function invalidProperty(string $name, string $class): static
    {
        return new static("Invalid property '{$name}' on {$class}.");
    }
}
