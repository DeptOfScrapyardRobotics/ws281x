<?php

namespace DeptOfScrapyardRobotics\Displays\WS281x;

use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xColorOrder;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xCorner;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xEncoding;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xWiring;
use ReflectionMethod;
use ReflectionParameter;

/**
 * A string of lights: the picture it shows, how the string runs across that picture, and how the lights read their
 * data. A strip is a picture one row high. A setting the lights can change at run time is also a magic property on
 * the panel under the same key.
 */
class WS281xConfiguration
{
    protected bool $display_on = false;

    protected WS281xShape $shape;

    /**
     * @param  int  $width  pixels across the picture: the number of lights on a strip
     * @param  int  $height  pixels down it: 1 for a strip
     * @param  WS281xCorner  $corner  where the first light of a grid sits
     * @param  WS281xWiring  $wiring  how the string runs across a grid from there
     * @param  ?array<array-key, mixed>  $map  [x, y] for each light in wired order, for lights that are no full grid; it replaces $corner and $wiring
     * @param  int  $brightness  0 to 255: every color is scaled by it
     * @param  float  $gamma  above 0; 1.0 sends colors as given
     * @param  int  $latch_us  how long the line is held low before and after a frame, so the lights take it
     *
     * @throws WS281xException for a value the lights have no place for
     */
    public function __construct(
        protected int $width = 8,
        protected int $height = 1,
        protected WS281xColorOrder $order = WS281xColorOrder::GRB,
        protected WS281xCorner $corner = WS281xCorner::TOP_LEFT,
        protected WS281xWiring $wiring = WS281xWiring::ROWS,
        protected ?array $map = null,
        protected int $brightness = 255,
        protected float $gamma = 1.0,
        protected WS281xEncoding $encoding = WS281xEncoding::FOUR_BITS,
        protected int $latch_us = 300,
    ) {
        WS281xException::ensureBetween('width', $width, 1, 0xFFFF);
        WS281xException::ensureBetween('height', $height, 1, 0xFFFF);
        WS281xException::ensureBetween('brightness', $brightness, 0, 0xFF);
        WS281xException::ensureBetween('latch_us', $latch_us, 1, 10_000);

        if (! ($gamma > 0.0) || is_infinite($gamma)) {
            throw WS281xException::invalidGamma($gamma);
        }

        $this->shape = is_null($map)
            ? WS281xShape::grid($width, $height, $corner, $wiring)
            : WS281xShape::mapped($width, $height, $map);
    }

    /**
     * Built from a config entry's `panel` array: constructor arguments by name.
     *
     * @param  array<string, mixed>  $panel
     *
     * @throws WS281xException for a key the constructor does not take
     */
    public static function fromArray(array $panel): static
    {
        $known = array_map(
            static fn (ReflectionParameter $parameter): string => $parameter->getName(),
            (new ReflectionMethod(static::class, '__construct'))->getParameters(),
        );

        foreach (array_keys($panel) as $key) {
            if (! in_array($key, $known, true)) {
                throw WS281xException::invalidProperty((string) $key, static::class);
            }
        }

        return new static(...$panel);
    }

    public function get(string $var): mixed
    {
        return property_exists($this, $var) ? $this->$var : throw WS281xException::invalidProperty($var, static::class);
    }

    public function set(string $var, mixed $value): void
    {
        if (! property_exists($this, $var)) {
            throw WS281xException::invalidProperty($var, static::class);
        }

        $this->$var = $value;
    }
}
