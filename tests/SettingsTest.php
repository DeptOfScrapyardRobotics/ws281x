<?php

use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xColorOrder;
use DeptOfScrapyardRobotics\Displays\WS281x\Tests\Support\FakeSPITransport;
use DeptOfScrapyardRobotics\Displays\WS281x\Transports\WS281xSPITransport;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281x;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281xConfiguration;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281xException;

it('boots with one frame of dark lights and comes up switched on', function (): void {
    $spi = new FakeSPITransport;

    $lights = new WS281x(new WS281xSPITransport($spi, 3_200_000), new WS281xConfiguration(width: 2), boot_now: true);

    expect($lights->hasBooted())->toBeTrue()
        ->and($spi->writes)->toHaveCount(1)
        ->and(ws281xRead($spi->writes[0]))->toBe(array_fill(0, 6, 0x00))
        ->and($lights->display_on)->toBeTrue();
});

it('sends nothing until it is booted', function (): void {
    $spi = new FakeSPITransport;

    $lights = new WS281x(new WS281xSPITransport($spi, 3_200_000));

    expect($lights->hasBooted())->toBeFalse()
        ->and($spi->writes)->toBe([])
        ->and($lights->display_on)->toBeFalse();
});

it('switches the lights dark and back with their colors kept', function (): void {
    [$lights, $spi] = ws281xLights(['width' => 2, 'order' => WS281xColorOrder::RGB]);
    $lights->fill(0x10, 0x20, 0x30);
    $spi->forget();

    $lights->setDisplay(false);

    expect(ws281xRead($spi->writes[0]))->toBe(array_fill(0, 6, 0x00))
        ->and($lights->display_on)->toBeFalse()
        ->and($lights->get(0))->toBe([0x10, 0x20, 0x30, 0x00]);

    $lights->set(1, 0x40, 0x50, 0x60)->show();

    // shown while off: still dark
    expect(ws281xRead($spi->writes[1]))->toBe(array_fill(0, 6, 0x00));

    $lights->displayOn();

    expect(ws281xRead($spi->writes[2]))->toBe([0x10, 0x20, 0x30, 0x40, 0x50, 0x60])
        ->and($lights->display_on)->toBeTrue();
});

it('scales every color by the brightness', function (int $brightness, array $wire): void {
    [$lights, $spi] = ws281xLights(['width' => 1, 'order' => WS281xColorOrder::RGB, 'brightness' => $brightness]);

    $lights->set(0, 0xFF, 0x80, 0x01)->show();

    expect(ws281xRead($spi->writes[0]))->toBe($wire)
        ->and($lights->get(0))->toBe([0xFF, 0x80, 0x01, 0x00]);
})->with([
    'full' => [255, [0xFF, 0x80, 0x01]],
    'half' => [128, [128, 64, 1]],
    'a quarter' => [64, [64, 32, 0]],
    'none' => [0, [0, 0, 0]],
]);

it('sends the colors again when the brightness changes', function (): void {
    [$lights, $spi] = ws281xLights(['width' => 1, 'order' => WS281xColorOrder::RGB]);
    $lights->fill(0xFF, 0x80, 0x00);
    $spi->forget();

    $lights->brightness = 128;

    expect($spi->writes)->toHaveCount(1)
        ->and(ws281xRead($spi->writes[0]))->toBe([128, 64, 0])
        ->and($lights->brightness)->toBe(128);

    $lights->show();

    expect(ws281xRead($spi->writes[1]))->toBe([128, 64, 0]);
});

it('bends the colors by the gamma', function (): void {
    [$lights, $spi] = ws281xLights(['width' => 1, 'order' => WS281xColorOrder::RGB, 'gamma' => 2.0]);

    $lights->set(0, 0xFF, 0x80, 0x00)->show();

    // 255 × (128 / 255)² is 64.25
    expect(ws281xRead($spi->writes[0]))->toBe([255, 64, 0]);

    $lights->gamma = 1.0;

    expect(ws281xRead($spi->writes[1]))->toBe([0xFF, 0x80, 0x00])
        ->and($lights->gamma)->toBe(1.0);
});

it('sends the colors again in a new order', function (): void {
    [$lights, $spi] = ws281xLights(['width' => 1]);
    $lights->fill(0x11, 0x22, 0x33);
    $spi->forget();

    $lights->order = WS281xColorOrder::BGR;

    expect(ws281xRead($spi->writes[0]))->toBe([0x33, 0x22, 0x11])
        ->and($lights->order)->toBe(WS281xColorOrder::BGR);
});

it('keeps the old setting when a new one is refused', function (): void {
    [$lights, $spi] = ws281xLights(['width' => 1]);

    expect(fn () => $lights->brightness = 300)->toThrow(WS281xException::class, 'brightness 300 is outside 0 to 255')
        ->and(fn () => $lights->gamma = 0.0)->toThrow(WS281xException::class, 'gamma 0 must be above 0')
        ->and($spi->writes)->toBe([])
        ->and([$lights->brightness, $lights->gamma])->toBe([255, 1.0]);
});

it('keeps the old setting when the bus refuses the frame that carries the new one', function (): void {
    [$lights, $spi] = ws281xLights(['width' => 1, 'order' => WS281xColorOrder::RGB]);
    $lights->fill(0xFF, 0xFF, 0xFF);
    $spi->answer = -1;

    expect(fn () => $lights->brightness = 10)->toThrow(WS281xException::class, 'the bus did not take the frame')
        ->and(fn () => $lights->setDisplay(false))->toThrow(WS281xException::class, 'the bus did not take the frame')
        ->and(fn () => $lights->order = WS281xColorOrder::BGR)->toThrow(WS281xException::class, 'the bus did not take the frame')
        ->and([$lights->brightness, $lights->display_on, $lights->order])->toBe([255, true, WS281xColorOrder::RGB]);

    $spi->answer = null;
    $spi->forget();
    $lights->show();

    expect(ws281xRead($spi->writes[0]))->toBe([0xFF, 0xFF, 0xFF]);
});

it('reads and writes only its settings through properties', function (): void {
    [$lights] = ws281xLights();

    expect(fn () => $lights->nope)->toThrow(WS281xException::class, "Invalid property 'nope'")
        ->and(fn () => $lights->nope = 1)->toThrow(WS281xException::class, "Invalid property 'nope'")
        ->and(fn () => $lights->width)->toThrow(WS281xException::class, "Invalid property 'width'");
});
