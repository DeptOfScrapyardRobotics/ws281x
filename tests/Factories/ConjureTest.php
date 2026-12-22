<?php

use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xColorOrder;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xCorner;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xEncoding;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xWiring;
use DeptOfScrapyardRobotics\Displays\WS281x\Providers\WS281xServiceProvider;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281x;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281xException;
use GeneralPurposeIO\Contracts\SPI\SPIEndianness;
use GeneralPurposeIO\Contracts\SPI\SPIMode;

/** The provider's config with the app's wiring over it, booted onto the bench's catalog. */
function ws281xBench(array $wiring): array
{
    $bench = fakeBench(['circuits' => ['ws281x' => $wiring]]);
    $provider = new WS281xServiceProvider($bench['app']);
    $provider->register();
    $provider->boot();

    return $bench;
}

function ws281xSpiWiring(array $overrides = []): array
{
    return array_replace_recursive([
        'default_config' => 'spi',
        'configs' => ['spi' => [
            'driver' => 'fake',
            'device' => 0,
            'chip_select' => 0,
            'panel' => ['width' => 12],
        ]],
    ], $overrides);
}

it('conjures booted lights: bus in mode 0, chip select clocked at four times 800 kHz, one dark frame', function (): void {
    $bench = ws281xBench(ws281xSpiWiring());

    $lights = $bench['app']->make('circuit')->conjure('ws281x');
    $slave = $bench['spi']->slaves['0:0'];

    expect($lights)->toBeInstanceOf(WS281x::class)
        ->and($lights->hasBooted())->toBeTrue()
        ->and([$lights->count(), $lights->width(), $lights->height()])->toBe([12, 12, 1])
        ->and($bench['spi']->settingsOf(0)->mode)->toBe(SPIMode::MODE_0)
        ->and($slave->clock())->toBe(3_200_000)
        ->and($lights->transport()->clock())->toBe(3_200_000)
        ->and($bench['spi']->opened)->toBe([0])
        ->and($slave->writes)->toHaveCount(1)
        ->and(ws281xRead($slave->writes[0]))->toBe(array_fill(0, 36, 0x00));
});

it('clocks the bus at the data rate times the encoding', function (array $spi, array $panel, int $clock): void {
    $bench = ws281xBench(ws281xSpiWiring(['configs' => ['spi' => [...$spi, 'panel' => $panel]]]));

    $bench['app']->make('circuit')->conjure('ws281x');

    expect($bench['spi']->slaves['0:0']->clock())->toBe($clock)
        ->and($bench['spi']->settingsOf(0)->speed)->toBe($clock);
})->with([
    '800 kHz, three bus bits' => [[], ['encoding' => WS281xEncoding::THREE_BITS], 2_400_000],
    '400 kHz, four bus bits' => [['speed' => 400_000], [], 1_600_000],
    '400 kHz, three bus bits' => [['speed' => 400_000], ['encoding' => WS281xEncoding::THREE_BITS], 1_200_000],
]);

it('builds the configuration from the panel settings', function (): void {
    $bench = ws281xBench(ws281xSpiWiring(['configs' => ['spi' => ['panel' => [
        'width' => 16, 'height' => 16, 'order' => WS281xColorOrder::GRBW, 'corner' => WS281xCorner::BOTTOM_LEFT,
        'wiring' => WS281xWiring::SERPENTINE_COLUMNS, 'brightness' => 40, 'gamma' => 2.2, 'latch_us' => 80,
    ]]]]));

    $lights = $bench['app']->make('circuit')->conjure('ws281x');

    expect([$lights->count(), $lights->width(), $lights->height()])->toBe([256, 16, 16])
        ->and([$lights->order, $lights->brightness, $lights->gamma])->toBe([WS281xColorOrder::GRBW, 40, 2.2])
        ->and($lights->config()->get('corner'))->toBe(WS281xCorner::BOTTOM_LEFT)
        ->and(ws281xQuiet($bench['spi']->slaves['0:0']->writes[0]))->toBe(32);
});

it('takes the package\'s own picture when the app names none', function (): void {
    $wiring = ws281xSpiWiring();
    unset($wiring['configs']['spi']['panel']);

    $lights = ws281xBench($wiring)['app']->make('circuit')->conjure('ws281x');

    expect([$lights->width(), $lights->height(), $lights->order])->toBe([8, 1, WS281xColorOrder::GRB]);
});

it('refuses a panel setting the lights do not have before touching the bus', function (): void {
    $bench = ws281xBench(ws281xSpiWiring(['configs' => ['spi' => ['panel' => ['widht' => 12]]]]));

    expect(fn () => $bench['app']->make('circuit')->conjure('ws281x'))->toThrow(WS281xException::class, "'widht'")
        ->and($bench['spi']->opened)->toBe([]);
});

it('refuses a mode that does not exist and a data rate below 1 before touching the bus', function (array $spi, string $message): void {
    $bench = ws281xBench(ws281xSpiWiring(['configs' => ['spi' => $spi]]));

    expect(fn () => $bench['app']->make('circuit')->conjure('ws281x'))->toThrow(WS281xException::class, $message)
        ->and($bench['spi']->opened)->toBe([]);
})->with([
    'mode 4' => [['mode' => 4], 'SPI mode 4 does not exist'],
    'data rate 0' => [['speed' => 0], 'data rate 0 must be at least 1 bit a second'],
]);

it('shares a bus the app opened in the same mode and refuses one in another', function (int $bus_mode, bool $shared): void {
    $bench = ws281xBench(ws281xSpiWiring());
    $bench['app']->make('gpio.spi')->driver('fake')->connectTo(0)->mode($bus_mode)->register();

    $conjure = fn () => $bench['app']->make('circuit')->conjure('ws281x');

    $shared
        ? expect($conjure())->toBeInstanceOf(WS281x::class)
        : expect($conjure)->toThrow(WS281xException::class, "runs in mode {$bus_mode}; these lights are configured for mode 0");
})->with([
    'mode 0' => [0, true],
    'mode 3' => [3, false],
]);

it('clocks its own chip select on a bus the app opened at another speed', function (): void {
    $bench = ws281xBench(ws281xSpiWiring());
    $bench['app']->make('gpio.spi')->driver('fake')->connectTo(0)->speed(10_000_000)->register();

    $bench['app']->make('circuit')->conjure('ws281x');

    expect($bench['spi']->slaves['0:0']->clock())->toBe(3_200_000)
        ->and($bench['spi']->settingsOf(0)->speed)->toBe(10_000_000)
        ->and($bench['spi']->opened)->toBe([0]);
});

it('refuses a bus the app opened low bit first', function (): void {
    $bench = ws281xBench(ws281xSpiWiring());
    $bench['app']->make('gpio.spi')->driver('fake')->connectTo(0)->endianness(SPIEndianness::LSB)->register();

    expect(fn () => $bench['app']->make('circuit')->conjure('ws281x'))->toThrow(WS281xException::class, 'sends the low bit of a byte first');
});

it('builds without booting when boot_now is false', function (): void {
    $bench = ws281xBench(ws281xSpiWiring(['configs' => ['spi' => ['boot_now' => false]]]));

    $lights = $bench['app']->make('circuit')->conjure('ws281x');

    expect($lights->hasBooted())->toBeFalse()
        ->and($bench['spi']->slaves['0:0']->writes)->toBe([]);
});

it('builds from the factory called by hand', function (): void {
    fakeBench();

    $lights = WS281x::spi('fake', 1, chip_select: 1, panel: ['width' => 4]);

    expect($lights->count())->toBe(4)->and($lights->hasBooted())->toBeTrue();
});
