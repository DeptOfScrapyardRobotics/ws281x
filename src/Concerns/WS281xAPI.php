<?php

namespace DeptOfScrapyardRobotics\Displays\WS281x\Concerns;

use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xColorOrder;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281xConfiguration;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281xException;

/**
 * The settings lights can change while they run. A setting is sent to the lights as a frame drawn with it, then kept
 * in the configuration under its key.
 */
trait WS281xAPI
{
    abstract public function config(): WS281xConfiguration;

    /**
     * The colors as they are, sent to the lights. An argument left null is taken from the configuration.
     *
     * @param  ?list<string>  $codes
     */
    abstract protected function present(?bool $lit = null, ?array $codes = null, ?WS281xColorOrder $order = null): void;

    /** @return list<string> the bus bytes for each value a color can have, at this brightness and gamma */
    abstract protected function codesFor(int $brightness, float $gamma): array;

    /** Takes the codes every later frame is drawn with. */
    abstract protected function keepCodes(array $codes): void;

    /** @return array<string, string> each run-time setting's configuration key, and the method that writes it */
    protected static function settings(): array
    {
        return [
            'display_on' => 'setDisplay',
            'brightness' => 'setBrightness',
            'gamma' => 'setGamma',
            'order' => 'setColorOrder',
        ];
    }

    /**
     * Every run-time setting under its config key: reads come from config(), writes go to the lights and then config().
     *
     * @throws WS281xException
     */
    public function __get(string $name): mixed
    {
        return isset(static::settings()[$name])
            ? $this->config()->get($name)
            : throw WS281xException::invalidProperty($name, static::class);
    }

    /** @throws WS281xException */
    public function __set(string $name, mixed $value): void
    {
        $setter = static::settings()[$name] ?? throw WS281xException::invalidProperty($name, static::class);

        $this->$setter($value);
    }

    /** Off sends every light dark; the colors are kept and come back with on. */
    public function setDisplay(bool $on): void
    {
        $this->present(lit: $on);
        $this->config()->set('display_on', $on);
    }

    public function displayOn(): void
    {
        $this->setDisplay(true);
    }

    public function displayOff(): void
    {
        $this->setDisplay(false);
    }

    /** @throws WS281xException for a brightness outside 0 to 255 */
    public function setBrightness(int $brightness): void
    {
        WS281xException::ensureBetween('brightness', $brightness, 0, 0xFF);

        $codes = $this->codesFor($brightness, $this->config()->get('gamma'));
        $this->present(codes: $codes);
        $this->keepCodes($codes);
        $this->config()->set('brightness', $brightness);
    }

    /** @throws WS281xException for a gamma that is not above 0 */
    public function setGamma(float $gamma): void
    {
        if (! ($gamma > 0.0) || is_infinite($gamma)) {
            throw WS281xException::invalidGamma($gamma);
        }

        $codes = $this->codesFor($this->config()->get('brightness'), $gamma);
        $this->present(codes: $codes);
        $this->keepCodes($codes);
        $this->config()->set('gamma', $gamma);
    }

    /** The colors stay as they were set; a white that was set shows only under an order that has one. */
    public function setColorOrder(WS281xColorOrder $order): void
    {
        $this->present(order: $order);
        $this->config()->set('order', $order);
    }
}
