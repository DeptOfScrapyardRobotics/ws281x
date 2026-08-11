<?php

namespace DeptOfScrapyardRobotics\Actuators\WS281x\Concerns;

use DeptOfScrapyardRobotics\Actuators\WS281x\Enums\Ws281xSpiTiming;
use GeneralPurposeIO\SPI\SPI;
use GeneralPurposeIO\SPI\SPIDevice;

trait BuildsWS281xSPI
{
    protected static function spiDevice(
        string|int $device,
        string|int $chip_select,
        ?string $adapter = null,
    ): SPIDevice {
        return SPI::adapter($adapter)
            ->device($device)
            ->mode(0)
            ->speed(Ws281xSpiTiming::CLOCK_HZ->value)
            ->bus()
            ->select($chip_select);
    }
}
