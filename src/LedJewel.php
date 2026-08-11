<?php

namespace DeptOfScrapyardRobotics\Actuators\WS281x;

use DeptOfScrapyardRobotics\Actuators\WS281x\Concerns\BuildsWS281xSPI;
use DeptOfScrapyardRobotics\Actuators\WS281x\Enums\ColorOrder;
use GeneralPurposeIO\Contracts\Circuits\Attributes\IntegratedCircuit;
use GeneralPurposeIO\Contracts\Circuits\Attributes\Pinout;
use GeneralPurposeIO\SPI\SPIDevice;
use Waveforms\Contracts\Actuation\Interfaces\LEDJewel as LEDJewelContract;

#[IntegratedCircuit('SPI')]
#[Pinout(['SPI' => ['driver', 'device', 'chip_select']])]
class LedJewel extends WS281x implements LEDJewelContract
{
    use BuildsWS281xSPI;

    public static function spi(
        string|int $device,
        string|int $chip_select,
        int $pixel_count = 7,
        ?string $adapter = null,
        ColorOrder $color_order = ColorOrder::GRB,
        float $brightness = 1.0,
    ): static {
        return static::fromSPIBus(
            static::spiDevice($device, $chip_select, $adapter),
            $pixel_count,
            $color_order,
            $brightness,
        );
    }

    public static function fromSPIBus(
        SPIDevice $spi,
        int $pixel_count = 7,
        ColorOrder $color_order = ColorOrder::GRB,
        float $brightness = 1.0,
    ): static {
        return new static(
            new WS281xCarrierTransport(spi: $spi),
            $pixel_count,
            $color_order,
            $brightness,
        );
    }
}
