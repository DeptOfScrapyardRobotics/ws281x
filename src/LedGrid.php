<?php

namespace DeptOfScrapyardRobotics\Actuators\WS281x;

use DeptOfScrapyardRobotics\Actuators\WS281x\Concerns\BuildsWS281xSPI;
use DeptOfScrapyardRobotics\Actuators\WS281x\Enums\ColorOrder;
use GeneralPurposeIO\Contracts\Circuits\Attributes\IntegratedCircuit;
use GeneralPurposeIO\Contracts\Circuits\Attributes\Pinout;
use GeneralPurposeIO\SPI\SPIDevice;
use Waveforms\Contracts\Actuation\Interfaces\LEDGrid as LEDGridContract;

#[IntegratedCircuit('SPI')]
#[Pinout(['SPI' => ['driver', 'device', 'chip_select']])]
class LedGrid extends WS281x implements LEDGridContract
{
    use BuildsWS281xSPI;

    public function __construct(
        WS281xCarrierTransport $transport,
        protected int $grid_columns,
        protected int $grid_rows,
        ColorOrder $color_order = ColorOrder::GRB,
        float $brightness = 1.0,
    ) {
        if ($grid_columns <= 0 || $grid_rows <= 0) {
            throw WS281xException::invalidGridDimensions($grid_columns, $grid_rows);
        }

        parent::__construct(
            $transport,
            $grid_columns * $grid_rows,
            $color_order,
            $brightness,
        );
    }

    public static function spi(
        string|int $device,
        string|int $chip_select,
        int $columns,
        int $rows,
        ?string $adapter = null,
        ColorOrder $color_order = ColorOrder::GRB,
        float $brightness = 1.0,
    ): static {
        return static::fromSPIBus(
            static::spiDevice($device, $chip_select, $adapter),
            $columns,
            $rows,
            $color_order,
            $brightness,
        );
    }

    public static function fromSPIBus(
        SPIDevice $spi,
        int $columns,
        int $rows,
        ColorOrder $color_order = ColorOrder::GRB,
        float $brightness = 1.0,
    ): static {
        return new static(
            new WS281xCarrierTransport(spi: $spi),
            $columns,
            $rows,
            $color_order,
            $brightness,
        );
    }

    public function columns(): int
    {
        return $this->grid_columns;
    }

    public function rows(): int
    {
        return $this->grid_rows;
    }

    public function indexAt(int $x, int $y): int
    {
        if ($x < 0 || $x >= $this->grid_columns || $y < 0 || $y >= $this->grid_rows) {
            throw WS281xException::invalidPixel(
                ($y * $this->grid_columns) + $x,
                $this->pixelCount(),
            );
        }

        return ($y * $this->grid_columns) + $x;
    }
}
