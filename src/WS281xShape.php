<?php

namespace DeptOfScrapyardRobotics\Displays\WS281x;

use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xCorner;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xWiring;

/**
 * Where each light sits in the picture. The lights are one string, numbered in the order the data reaches them; a
 * picture is rows of pixels. This is the table between the two, so a strip, a matrix wired back and forth and lights
 * placed by hand are all sent a picture the same way.
 */
final readonly class WS281xShape
{
    /** @var array<int, int> the light at each place that has one, by place */
    private array $lights;

    /**
     * @param  list<int>  $places  each light's place in the picture, counted row by row: y × width + x
     */
    private function __construct(
        public int $width,
        public int $height,
        public array $places,
    ) {
        $this->lights = array_flip($places);
    }

    /** A full grid: a strip is a grid one row high. */
    public static function grid(int $width, int $height, WS281xCorner $corner = WS281xCorner::TOP_LEFT, WS281xWiring $wiring = WS281xWiring::ROWS): self
    {
        [$lines, $length] = $wiring->byColumns() ? [$width, $height] : [$height, $width];
        $places = [];

        for ($line = 0; $line < $lines; $line++) {
            for ($step = 0; $step < $length; $step++) {
                $along = $wiring->turnsBack() && $line % 2 === 1 ? $length - 1 - $step : $step;
                [$x, $y] = $wiring->byColumns() ? [$line, $along] : [$along, $line];

                $x = $corner->fromRight() ? $width - 1 - $x : $x;
                $y = $corner->fromBottom() ? $height - 1 - $y : $y;

                $places[] = $y * $width + $x;
            }
        }

        return new self($width, $height, $places);
    }

    /**
     * Lights placed by hand, such as a ring: each light's column and row, in the order the lights are wired. A place
     * may hold no light; none may hold two.
     *
     * @param  array<array-key, mixed>  $map  [x, y] for each light
     *
     * @throws WS281xException for a light that is not two whole numbers inside the picture, or a place given twice
     */
    public static function mapped(int $width, int $height, array $map): self
    {
        $places = [];

        foreach (array_values($map) as $light => $at) {
            if (! is_array($at) || count($at) !== 2 || ! is_int($at[0] ?? null) || ! is_int($at[1] ?? null)) {
                throw WS281xException::lightHasNoPlace($light);
            }

            [$x, $y] = $at;

            if ($x < 0 || $y < 0 || $x >= $width || $y >= $height) {
                throw WS281xException::lightOutsidePicture($light, $x, $y, $width, $height);
            }

            if (in_array($y * $width + $x, $places, true)) {
                throw WS281xException::placeTakenTwice($light, $x, $y);
            }

            $places[] = $y * $width + $x;
        }

        if ($places === []) {
            throw WS281xException::noLights();
        }

        return new self($width, $height, $places);
    }

    public function count(): int
    {
        return count($this->places);
    }

    /** The light at a column and row, or null where the picture has none. */
    public function lightAt(int $x, int $y): ?int
    {
        if ($x < 0 || $y < 0 || $x >= $this->width || $y >= $this->height) {
            return null;
        }

        return $this->lights[$y * $this->width + $x] ?? null;
    }
}
