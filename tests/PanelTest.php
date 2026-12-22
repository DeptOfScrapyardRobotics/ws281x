<?php

use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xColorOrder;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xCorner;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xWiring;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281xConfiguration;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281xException;
use GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException;
use GeneralPurposeIO\Contracts\IntegratedCircuits\DisplayPanel;
use GeneralPurposeIO\Contracts\IntegratedCircuits\PanelLayout;
use GeneralPurposeIO\Contracts\IntegratedCircuits\RefreshesOnCommand;
use GeneralPurposeIO\Contracts\IntegratedCircuits\StatesLayout;
use GeneralPurposeIO\Contracts\IntegratedCircuits\Switchable;
use GeneralPurposeIO\Contracts\IntegratedCircuits\TransmitsFromMemory;
use GeneralPurposeIO\Contracts\IntegratedCircuits\WindowAddressable;

/** A picture where pixel n holds blue n, green n + 100 and red n + 200: every byte says where it came from. */
function ws281xPicture(int $pixels): array
{
    return array_merge(...array_map(fn (int $pixel): array => [$pixel, $pixel + 100, $pixel + 200], range(0, $pixels - 1)));
}

it('is a panel that states its layout, switches and takes memory, with no window and no refresh', function (): void {
    [$lights] = ws281xLights();

    expect($lights)->toBeInstanceOf(DisplayPanel::class)
        ->toBeInstanceOf(StatesLayout::class)
        ->toBeInstanceOf(Switchable::class)
        ->toBeInstanceOf(TransmitsFromMemory::class)
        ->not->toBeInstanceOf(WindowAddressable::class)
        ->not->toBeInstanceOf(RefreshesOnCommand::class)
        ->and($lights->layout())->toBe(PanelLayout::BGR888);
});

it('shows a picture on a strip, one pixel a light', function (): void {
    [$lights, $spi] = ws281xLights(['width' => 3, 'order' => WS281xColorOrder::RGB]);

    $lights->transmit(0, 0, ws281xPicture(3));

    expect(ws281xRead($spi->writes[0]))->toBe([200, 100, 0, 201, 101, 1, 202, 102, 2])
        ->and($lights->get(1))->toBe([201, 101, 1, 0]);
});

it('gives each light of a matrix the pixel at its place', function (WS281xCorner $corner, WS281xWiring $wiring, array $pixels): void {
    [$lights, $spi] = ws281xLights(['width' => 3, 'height' => 2, 'corner' => $corner, 'wiring' => $wiring, 'order' => WS281xColorOrder::RGB]);

    $lights->transmit(0, 0, ws281xPicture(6), 3, 2);

    // the blue byte of each light, last on the wire in RGB order, names the pixel it took
    expect(array_column(array_chunk(ws281xRead($spi->writes[0]), 3), 2))->toBe($pixels);
})->with([
    'row by row' => [WS281xCorner::TOP_LEFT, WS281xWiring::ROWS, [0, 1, 2, 3, 4, 5]],
    'rows back and forth' => [WS281xCorner::TOP_LEFT, WS281xWiring::SERPENTINE_ROWS, [0, 1, 2, 5, 4, 3]],
    'columns back and forth from the bottom left' => [WS281xCorner::BOTTOM_LEFT, WS281xWiring::SERPENTINE_COLUMNS, [3, 0, 1, 4, 5, 2]],
    'rows back and forth from the bottom right' => [WS281xCorner::BOTTOM_RIGHT, WS281xWiring::SERPENTINE_ROWS, [5, 4, 3, 0, 1, 2]],
]);

it('reorders a picture\'s colors for the lights and leaves a white dark', function (): void {
    [$lights, $spi] = ws281xLights(['width' => 2, 'order' => WS281xColorOrder::GRBW]);

    $lights->transmit(0, 0, [0x11, 0x22, 0x33, 0x44, 0x55, 0x66]);

    expect(ws281xRead($spi->writes[0]))->toBe([0x22, 0x33, 0x11, 0x00, 0x55, 0x66, 0x44, 0x00]);
});

it('drops the pixels of a picture where lights placed by hand have none', function (): void {
    [$lights, $spi] = ws281xLights(['width' => 3, 'height' => 3, 'map' => [[1, 0], [2, 1], [1, 2], [0, 1]], 'order' => WS281xColorOrder::RGB]);

    $lights->transmit(0, 0, ws281xPicture(9));

    expect(array_column(array_chunk(ws281xRead($spi->writes[0]), 3), 2))->toBe([1, 5, 7, 3]);
});

it('takes a whole picture only', function (array $window, string $message): void {
    [$lights, $spi] = ws281xLights(['width' => 4, 'height' => 2]);

    expect(fn () => $lights->transmit(...$window))->toThrow(WS281xException::class, $message)
        ->and($spi->writes)->toBe([]);
})->with([
    'an origin across' => [[1, 0, ws281xPicture(8)], 'a whole picture at a time, and were given 4×2 at (1, 0)'],
    'an origin down' => [[0, 1, ws281xPicture(8)], 'a whole picture at a time, and were given 4×2 at (0, 1)'],
    'a narrower window' => [[0, 0, ws281xPicture(4), 2, 2], 'a whole picture at a time, and were given 2×2 at (0, 0)'],
    'a shorter window' => [[0, 0, ws281xPicture(4), 4, 1], 'a whole picture at a time, and were given 4×1 at (0, 0)'],
]);

it('counts a picture\'s bytes before it sends any', function (int $given): void {
    [$lights, $spi] = ws281xLights(['width' => 4, 'height' => 2]);

    expect(fn () => $lights->transmit(0, 0, array_fill(0, $given, 0)))->toThrow(WS281xException::class, "need 24 bytes for their picture, three a pixel, and were given {$given}")
        ->and($spi->writes)->toBe([]);
})->with([23, 25, 0, 32]);

it('refuses a configuration the lights have no place for', function (array $panel, string $message): void {
    expect(fn () => WS281xConfiguration::fromArray($panel))->toThrow(WS281xException::class, $message);
})->with([
    'no width' => [['width' => 0], 'width 0 is outside 1 to 65535'],
    'no height' => [['height' => 0], 'height 0 is outside 1 to 65535'],
    'brightness past a byte' => [['brightness' => 256], 'brightness 256 is outside 0 to 255'],
    'no latch' => [['latch_us' => 0], 'latch_us 0 is outside 1 to 10000'],
    'gamma of zero' => [['gamma' => 0.0], 'gamma 0 must be above 0'],
    'a negative gamma' => [['gamma' => -1.5], 'gamma -1.5 must be above 0'],
    'a key it does not take' => [['widht' => 8], "Invalid property 'widht'"],
    'a map outside the picture' => [['width' => 2, 'height' => 2, 'map' => [[2, 0]]], 'outside the 2×2 picture'],
]);

it('roots its exception at the framework\'s circuit exception', function (): void {
    expect(WS281xException::invalidProperty('x', 'y'))->toBeInstanceOf(CircuitException::class);
});
