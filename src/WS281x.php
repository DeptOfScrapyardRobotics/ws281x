<?php

namespace DeptOfScrapyardRobotics\Actuators\WS281x;

use DeptOfScrapyardRobotics\Actuators\WS281x\Enums\ColorOrder;
use Waveforms\Contracts\Actuation\Interfaces\LEDShape;

abstract class WS281x implements LEDShape
{
    /** @var list<int> */
    protected array $pixels;

    public function __construct(
        protected WS281xCarrierTransport $transport,
        protected int $pixel_count,
        protected ColorOrder $color_order = ColorOrder::GRB,
        protected float $brightness = 1.0,
    ) {
        if ($pixel_count <= 0) {
            throw WS281xException::invalidPixelCount($pixel_count);
        }

        $this->setBrightness($brightness);
        $this->pixels = array_fill(0, $pixel_count, 0);
    }

    public function pixelCount(): int
    {
        return $this->pixel_count;
    }

    public function setPixelColor(
        int $pixel,
        int $color_or_red,
        ?int $green = null,
        ?int $blue = null,
        ?int $white = null,
    ): static {
        $this->assertPixel($pixel);
        $this->pixels[$pixel] = $this->color($color_or_red, $green, $blue, $white);

        return $this;
    }

    public function getPixelColor(int $pixel): int
    {
        $this->assertPixel($pixel);

        return $this->pixels[$pixel];
    }

    public function fill(
        int $color_or_red,
        ?int $green = null,
        ?int $blue = null,
        ?int $white = null,
    ): static {
        $color = $this->color($color_or_red, $green, $blue, $white);
        $this->pixels = array_fill(0, $this->pixel_count, $color);

        return $this;
    }

    public function clear(): static
    {
        return $this->fill(0);
    }

    public function setBrightness(float $brightness): static
    {
        if ($brightness < 0.0 || $brightness > 1.0) {
            throw WS281xException::invalidBrightness($brightness);
        }

        $this->brightness = $brightness;

        return $this;
    }

    public function show(): static
    {
        $bytes = [];

        foreach ($this->pixels as $pixel) {
            foreach ($this->color_order->bytes($pixel) as $channel) {
                $bytes[] = (int) round($channel * $this->brightness);
            }
        }

        $this->transport->transmit($bytes);

        return $this;
    }

    public function close(): void
    {
        $this->transport->close();
    }

    protected function color(
        int $color_or_red,
        ?int $green,
        ?int $blue,
        ?int $white,
    ): int {
        if (is_null($green) && is_null($blue) && is_null($white)) {
            $maximum = $this->color_order === ColorOrder::RGBW ? 0xffffffff : 0xffffff;
            if ($color_or_red < 0 || $color_or_red > $maximum) {
                throw WS281xException::invalidColorChannel($color_or_red);
            }

            return $color_or_red;
        }

        if (is_null($green) || is_null($blue)) {
            throw WS281xException::invalidColorArguments();
        }

        $white ??= 0;
        foreach ([$color_or_red, $green, $blue, $white] as $channel) {
            if ($channel < 0 || $channel > 255) {
                throw WS281xException::invalidColorChannel($channel);
            }
        }

        return ($white << 24) | ($color_or_red << 16) | ($green << 8) | $blue;
    }

    protected function assertPixel(int $pixel): void
    {
        if ($pixel < 0 || $pixel >= $this->pixel_count) {
            throw WS281xException::invalidPixel($pixel, $this->pixel_count);
        }
    }
}
