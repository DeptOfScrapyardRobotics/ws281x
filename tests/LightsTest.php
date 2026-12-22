<?php

use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xColorOrder;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xCorner;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xEncoding;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xWiring;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281xException;

it('sets lights by number and sends nothing until show', function (): void {
    [$lights, $spi] = ws281xLights(['width' => 3]);

    $lights->set(0, 0xFF, 0x00, 0x00)->set(2, 0x10, 0x20, 0x30);

    expect($spi->writes)->toBe([])
        ->and($lights->get(0))->toBe([0xFF, 0x00, 0x00, 0x00])
        ->and($lights->get(1))->toBe([0x00, 0x00, 0x00, 0x00])
        ->and($lights->get(2))->toBe([0x10, 0x20, 0x30, 0x00]);

    $lights->show();

    // green first, as a WS2812B reads it
    expect($spi->writes)->toHaveCount(1)
        ->and(ws281xRead($spi->writes[0]))->toBe([0x00, 0xFF, 0x00, 0x00, 0x00, 0x00, 0x20, 0x10, 0x30]);
});

it('sends a frame as one write under one chip select, quiet before and after', function (WS281xEncoding $encoding, int $quiet, int $coded): void {
    [$lights, $spi] = ws281xLights(['width' => 2, 'encoding' => $encoding]);

    $lights->fill(0xFF, 0xFF, 0xFF);

    $frame = $spi->writes[0];

    expect($spi->writes)->toHaveCount(1)
        ->and($spi->selections)->toBe(1)
        ->and(strlen($frame))->toBe($quiet + $coded + $quiet)
        ->and(substr($frame, 0, $quiet))->toBe(str_repeat("\x00", $quiet))
        ->and(substr($frame, -$quiet))->toBe(str_repeat("\x00", $quiet))
        ->and(ws281xRead($frame, $encoding))->toBe(array_fill(0, 6, 0xFF));
})->with([
    // 300 µs of quiet: 120 bytes at 3.2 MHz, 90 at 2.4 MHz. Two lights of three colors: 24 and 18 bus bytes.
    'four bus bits a bit' => [WS281xEncoding::FOUR_BITS, 120, 24],
    'three bus bits a bit' => [WS281xEncoding::THREE_BITS, 90, 18],
]);

it('holds the line quiet for the configured latch', function (int $latch_us, int $quiet): void {
    [$lights, $spi] = ws281xLights(['width' => 1, 'latch_us' => $latch_us]);

    $lights->show();

    expect(ws281xQuiet($spi->writes[0]))->toBe($quiet);
})->with([
    '50 µs' => [50, 20],
    '280 µs' => [280, 112],
    '1 µs is still one byte' => [1, 1],
]);

it('fills every light and shows it at once', function (): void {
    [$lights, $spi] = ws281xLights(['width' => 3]);

    $lights->fill(0x01, 0x02, 0x03);

    expect(ws281xRead($spi->writes[0]))->toBe([0x02, 0x01, 0x03, 0x02, 0x01, 0x03, 0x02, 0x01, 0x03])
        ->and($lights->get(1))->toBe([0x01, 0x02, 0x03, 0x00]);
});

it('clears every light and shows it at once', function (): void {
    [$lights, $spi] = ws281xLights(['width' => 2]);
    $lights->fill(0xFF, 0xFF, 0xFF);
    $spi->forget();

    $lights->clear();

    expect(ws281xRead($spi->writes[0]))->toBe(array_fill(0, 6, 0x00))
        ->and($lights->get(0))->toBe([0, 0, 0, 0]);
});

it('sends the colors in the order the lights read them', function (WS281xColorOrder $order, array $wire): void {
    [$lights, $spi] = ws281xLights(['width' => 1, 'order' => $order]);

    $lights->set(0, 0x11, 0x22, 0x33)->show();

    expect(ws281xRead($spi->writes[0]))->toBe($wire);
})->with([
    [WS281xColorOrder::RGB, [0x11, 0x22, 0x33]],
    [WS281xColorOrder::RBG, [0x11, 0x33, 0x22]],
    [WS281xColorOrder::GRB, [0x22, 0x11, 0x33]],
    [WS281xColorOrder::GBR, [0x22, 0x33, 0x11]],
    [WS281xColorOrder::BRG, [0x33, 0x11, 0x22]],
    [WS281xColorOrder::BGR, [0x33, 0x22, 0x11]],
    [WS281xColorOrder::RGBW, [0x11, 0x22, 0x33, 0x00]],
    [WS281xColorOrder::GRBW, [0x22, 0x11, 0x33, 0x00]],
]);

it('sends a fourth byte to lights that have a white', function (): void {
    [$lights, $spi] = ws281xLights(['width' => 2, 'order' => WS281xColorOrder::GRBW]);

    $lights->set(0, 0x11, 0x22, 0x33, 0x44)->set(1, 0, 0, 0, 0xFF)->show();

    expect(ws281xRead($spi->writes[0]))->toBe([0x22, 0x11, 0x33, 0x44, 0x00, 0x00, 0x00, 0xFF])
        ->and($lights->get(0))->toBe([0x11, 0x22, 0x33, 0x44]);
});

it('refuses a white on lights that have none', function (): void {
    [$lights, $spi] = ws281xLights(['width' => 2]);

    expect(fn () => $lights->set(0, 0, 0, 0, 1))->toThrow(WS281xException::class, 'no white channel')
        ->and(fn () => $lights->fill(0, 0, 0, 0xFF))->toThrow(WS281xException::class, 'no white channel')
        ->and($spi->writes)->toBe([])
        ->and($lights->get(0))->toBe([0, 0, 0, 0]);
});

it('refuses a light that is not on the string and a color outside a byte', function (string $call, array $arguments, string $message): void {
    [$lights, $spi] = ws281xLights(['width' => 4]);

    expect(fn () => $lights->$call(...$arguments))->toThrow(WS281xException::class, $message)
        ->and($spi->writes)->toBe([]);
})->with([
    'a light past the end' => ['set', [4, 0, 0, 0], 'Light 4 is not on the string: its lights are 0 to 3'],
    'a light before the start' => ['set', [-1, 0, 0, 0], 'Light -1 is not on the string: its lights are 0 to 3'],
    'reading past the end' => ['get', [4], 'Light 4 is not on the string: its lights are 0 to 3'],
    'red too high' => ['set', [0, 256, 0, 0], 'red 256 is outside 0 to 255'],
    'green below zero' => ['set', [0, 0, -1, 0], 'green -1 is outside 0 to 255'],
    'blue too high in a fill' => ['fill', [0, 0, 300], 'blue 300 is outside 0 to 255'],
]);

it('sets a light by its column and row through the shape', function (): void {
    [$lights, $spi] = ws281xLights(['width' => 3, 'height' => 2, 'wiring' => WS281xWiring::SERPENTINE_ROWS, 'order' => WS281xColorOrder::RGB]);

    // the second row runs right to left: its left end is the last light
    $lights->setAt(0, 1, 0xAA, 0xBB, 0xCC)->setAt(2, 0, 0x01, 0x02, 0x03)->show();

    expect($lights->get(5))->toBe([0xAA, 0xBB, 0xCC, 0x00])
        ->and($lights->get(2))->toBe([0x01, 0x02, 0x03, 0x00])
        ->and(array_slice(ws281xRead($spi->writes[0]), 15, 3))->toBe([0xAA, 0xBB, 0xCC])
        ->and(fn () => $lights->setAt(3, 0, 0, 0, 0))->toThrow(WS281xException::class, 'no light at (3, 0)')
        ->and(fn () => $lights->setAt(0, 2, 0, 0, 0))->toThrow(WS281xException::class, 'no light at (0, 2)');
});

it('counts its lights and states its picture', function (array $panel, int $count, int $width, int $height): void {
    [$lights] = ws281xLights($panel);

    expect([$lights->count(), $lights->width(), $lights->height()])->toBe([$count, $width, $height]);
})->with([
    'the default stick' => [[], 8, 8, 1],
    'a strip' => [['width' => 60], 60, 60, 1],
    'a matrix' => [['width' => 16, 'height' => 16, 'corner' => WS281xCorner::BOTTOM_LEFT, 'wiring' => WS281xWiring::SERPENTINE_COLUMNS], 256, 16, 16],
    'four lights placed in a 3×3 picture' => [['width' => 3, 'height' => 3, 'map' => [[1, 0], [2, 1], [1, 2], [0, 1]]], 4, 3, 3],
]);
