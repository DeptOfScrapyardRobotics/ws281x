<?php

use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xEncoding;
use DeptOfScrapyardRobotics\Displays\WS281x\Tests\Support\FakeSPITransport;
use DeptOfScrapyardRobotics\Displays\WS281x\Transports\WS281xSPITransport;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281x;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281xConfiguration;

/** @return array{0: WS281xSPITransport, 1: FakeSPITransport} the lights' transport and the bus under it */
function ws281xWire(int $clock = 3_200_000): array
{
    $spi = new FakeSPITransport;

    return [new WS281xSPITransport($spi, $clock), $spi];
}

/**
 * Lights on a fake bus at 800 kHz, booted, with their boot frame forgotten.
 *
 * @param  array<string, mixed>  $panel  the configuration's arguments
 * @return array{0: WS281x, 1: FakeSPITransport}
 */
function ws281xLights(array $panel = []): array
{
    $config = WS281xConfiguration::fromArray($panel);
    $spi = new FakeSPITransport;
    $lights = new WS281x(new WS281xSPITransport($spi, $config->get('encoding')->clock(800_000)), $config, boot_now: true);
    $spi->forget();

    return [$lights, $spi];
}

/**
 * A frame read back the way the lights read it: the quiet at each end taken off, then every bus-bit group turned back
 * into the bit it draws. Anything that is not a drawn bit fails the test that reads it.
 *
 * @return list<int> the bytes the lights would take, in wire order
 */
function ws281xRead(string $frame, WS281xEncoding $encoding = WS281xEncoding::FOUR_BITS): array
{
    $data = trim($frame, "\x00");
    $bits = implode('', array_map(fn (int $byte): string => str_pad(decbin($byte), 8, '0', STR_PAD_LEFT), array_values(unpack('C*', $data))));
    [$zero, $one] = $encoding === WS281xEncoding::THREE_BITS ? ['100', '110'] : ['1000', '1110'];
    $read = '';

    foreach (str_split($bits, $encoding->value) as $group) {
        $read .= match ($group) {
            $zero => '0',
            $one => '1',
            default => throw new UnexpectedValueException("Bus bits [{$group}] draw no bit of a light."),
        };
    }

    return array_map(bindec(...), str_split($read, 8));
}

/** How many quiet bytes lead a frame. */
function ws281xQuiet(string $frame): int
{
    return strlen($frame) - strlen(ltrim($frame, "\x00"));
}
