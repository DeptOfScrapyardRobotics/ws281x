<?php

use DeptOfScrapyardRobotics\Actuators\WS281x\Enums\ColorOrder;
use DeptOfScrapyardRobotics\Actuators\WS281x\Enums\Ws281xSpiTiming;
use DeptOfScrapyardRobotics\Actuators\WS281x\LedGrid;
use DeptOfScrapyardRobotics\Actuators\WS281x\LedJewel;
use DeptOfScrapyardRobotics\Actuators\WS281x\LedRing;
use DeptOfScrapyardRobotics\Actuators\WS281x\LedStrip;
use DeptOfScrapyardRobotics\Actuators\WS281x\WS281xCarrierTransport;
use DeptOfScrapyardRobotics\Actuators\WS281x\WS281xException;
use GeneralPurposeIO\Contracts\Circuits\Attributes\IntegratedCircuit;
use GeneralPurposeIO\SPI\Drivers\SPIDriver;
use GeneralPurposeIO\SPI\SPIDevice;
use Waveforms\Contracts\Actuation\Interfaces\LEDGrid as LEDGridContract;
use Waveforms\Contracts\Actuation\Interfaces\LEDJewel as LEDJewelContract;
use Waveforms\Contracts\Actuation\Interfaces\LEDRing as LEDRingContract;
use Waveforms\Contracts\Actuation\Interfaces\LEDStrip as LEDStripContract;

require_once dirname(__DIR__, 3).'/vendor/autoload.php';
spl_autoload_register(function (string $class): void {
    $prefix = 'DeptOfScrapyardRobotics\\Actuators\\WS281x\\';
    if (str_starts_with($class, $prefix)) {
        require_once dirname(__DIR__).'/src/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
    }
});

final class FakeWS281xSPIDriver extends SPIDriver
{
    /** @var list<int> */
    public array $written = [];

    public bool $closed = false;

    public function read($chip_select, int $len): array|false
    {
        return array_fill(0, $len, 0);
    }

    public function write($chip_select, array|string $data): int
    {
        $this->written = is_array($data) ? array_values($data) : array_values(unpack('C*', $data));

        return count($this->written);
    }

    public function transfer($chip_select, array|string $data): array|false
    {
        return [];
    }

    public function close(): void
    {
        $this->closed = true;
    }
}

function ws281xDevice(FakeWS281xSPIDriver $driver): SPIDevice
{
    return new SPIDevice(0, $driver);
}

/** @return list<int> */
function encodedWS281xByte(int $byte): array
{
    $encoded = [];
    for ($bit = 7; $bit >= 0; $bit--) {
        $encoded[] = (($byte >> $bit) & 1) === 1
            ? Ws281xSpiTiming::SPI_ONE->value
            : Ws281xSpiTiming::SPI_ZERO->value;
    }

    return $encoded;
}

it('encodes WS281x data at the configured SPI timing', function () {
    $driver = new FakeWS281xSPIDriver;
    $transport = new WS281xCarrierTransport(spi: ws281xDevice($driver));

    $transport->transmit([0x00, 0xff, 0x00]);

    expect(Ws281xSpiTiming::CLOCK_HZ->value)->toBe(6_400_000)
        ->and($driver->written)->toHaveCount(152)
        ->and(array_slice($driver->written, 64, 8))->toBe(array_fill(0, 8, Ws281xSpiTiming::SPI_ZERO->value))
        ->and(array_slice($driver->written, 72, 8))->toBe(array_fill(0, 8, Ws281xSpiTiming::SPI_ONE->value));
});

it('buffers and shows strip pixels in GRB order', function () {
    $driver = new FakeWS281xSPIDriver;
    $strip = LedStrip::fromSPIBus(ws281xDevice($driver), 2);

    $strip->setPixelColor(0, 255, 0, 0)->show();

    expect($strip)->toBeInstanceOf(LEDStripContract::class)
        ->and($strip->length())->toBe(2)
        ->and($strip->getPixelColor(0))->toBe(0xff0000)
        ->and(array_slice($driver->written, 64, 8))->toBe(array_fill(0, 8, Ws281xSpiTiming::SPI_ZERO->value))
        ->and(array_slice($driver->written, 72, 8))->toBe(array_fill(0, 8, Ws281xSpiTiming::SPI_ONE->value));
});

it('encodes RGBW pixels in red green blue white order', function () {
    $driver = new FakeWS281xSPIDriver;
    $strip = LedStrip::fromSPIBus(
        ws281xDevice($driver),
        1,
        ColorOrder::RGBW,
    );

    $strip->setPixelColor(0, 1, 2, 4, 8)->show();

    expect($driver->written)->toHaveCount(160)
        ->and(array_slice($driver->written, 64, 8))->toBe(encodedWS281xByte(1))
        ->and(array_slice($driver->written, 72, 8))->toBe(encodedWS281xByte(2))
        ->and(array_slice($driver->written, 80, 8))->toBe(encodedWS281xByte(4))
        ->and(array_slice($driver->written, 88, 8))->toBe(encodedWS281xByte(8));

    $grid = LedGrid::fromSPIBus(ws281xDevice($driver), 1, 1, ColorOrder::RGBW);
    expect($grid->pixelCount())->toBe(1);
});

it('implements all concrete LED shape contracts', function () {
    $driver = new FakeWS281xSPIDriver;

    expect(LedJewel::fromSPIBus(ws281xDevice($driver)))->toBeInstanceOf(LEDJewelContract::class)
        ->and(LedRing::fromSPIBus(ws281xDevice($driver)))->toBeInstanceOf(LEDRingContract::class)
        ->and(LedGrid::fromSPIBus(ws281xDevice($driver), 4, 2))->toBeInstanceOf(LEDGridContract::class);
});

it('exposes row-major grid coordinates', function () {
    $driver = new FakeWS281xSPIDriver;
    $grid = LedGrid::fromSPIBus(ws281xDevice($driver), 4, 2, ColorOrder::RGB);

    expect($grid->columns())->toBe(4)
        ->and($grid->rows())->toBe(2)
        ->and($grid->indexAt(3, 1))->toBe(7)
        ->and($grid->pixelCount())->toBe(8);
});

it('declares SPI circuit attributes and provider aliases', function () {
    foreach ([LedStrip::class, LedJewel::class, LedRing::class, LedGrid::class] as $class) {
        $attributes = (new ReflectionClass($class))->getAttributes(IntegratedCircuit::class);
        expect($attributes[0]->getArguments())->toBe(['SPI'])
            ->and(method_exists($class, 'spi'))->toBeTrue()
            ->and(method_exists($class, 'fromSPIBus'))->toBeTrue();
    }

    $provider = file_get_contents(dirname(__DIR__).'/src/WS281xServiceProvider.php');
    expect($provider)->toContain(
        'Ws281xCatalogIc::STRIP',
        'Ws281xCatalogIc::JEWEL',
        'Ws281xCatalogIc::RING',
        'Ws281xCatalogIc::GRID',
    )->and(fn () => new WS281xCarrierTransport)->toThrow(WS281xException::class);
});
