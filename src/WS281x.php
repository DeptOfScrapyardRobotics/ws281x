<?php

namespace DeptOfScrapyardRobotics\Displays\WS281x;

use DeptOfScrapyardRobotics\Displays\WS281x\Concerns\ConjuresOverSPI;
use DeptOfScrapyardRobotics\Displays\WS281x\Concerns\WS281xAPI;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xColorOrder;
use DeptOfScrapyardRobotics\Displays\WS281x\Transports\WS281xSPITransport;
use GeneralPurposeIO\Contracts\IntegratedCircuits\PanelLayout;
use GeneralPurposeIO\Contracts\IntegratedCircuits\StatesLayout;
use GeneralPurposeIO\Contracts\IntegratedCircuits\Switchable;
use GeneralPurposeIO\Contracts\IntegratedCircuits\TransmitsFromMemory;
use GeneralPurposeIO\IntegratedCircuits\Bootable;

/**
 * A string of WS2811, WS2812, WS2812B, WS2813, WS2815 or SK6812 lights on an SPI bus's data-out line. It is lit one
 * light at a time by its number, or by its column and row, or sent a whole picture as a panel is: the configured
 * shape says which light each pixel of the picture is. The lights have no window to address, so every frame is all of
 * them. A picture in memory, such as a muxer's frame, is read through ext-posi and drawn the same way.
 * conjure('ws281x') or the spi() factory builds wired, booted lights from config.
 */
class WS281x extends Bootable implements StatesLayout, Switchable, TransmitsFromMemory
{
    use ConjuresOverSPI;
    use WS281xAPI;

    /** Every light's red, green, blue and white byte, in the order the lights are wired. */
    protected string $lights;

    /** @var list<string> the bus bytes for each value a color can have, at the configured brightness and gamma */
    protected array $codes;

    /** The ext-posi buffer a picture in memory is gathered into, made at the first transmitFrom() and freed with the lights. */
    private ?int $gathered = null;

    public function __construct(
        protected readonly WS281xSPITransport $transport,
        protected WS281xConfiguration $props = new WS281xConfiguration,
        bool $boot_now = false,
    ) {
        $this->lights = str_repeat("\x00", $props->get('shape')->count() * 4);
        $this->codes = $this->codesFor($props->get('brightness'), $props->get('gamma'));

        parent::__construct($boot_now);
    }

    public function width(): int
    {
        return $this->props->get('width');
    }

    public function height(): int
    {
        return $this->props->get('height');
    }

    /** How many lights are on the string. */
    public function count(): int
    {
        return $this->props->get('shape')->count();
    }

    public function layout(): PanelLayout
    {
        return PanelLayout::BGR888;
    }

    public function transport(): WS281xSPITransport
    {
        return $this->transport;
    }

    public function config(): WS281xConfiguration
    {
        return $this->props;
    }

    /**
     * A whole picture, row by row, three bytes a pixel as layout() says: blue, green, red. Each light takes the pixel at its place; a
     * pixel with no light is dropped. The lights show it at once.
     *
     * @throws WS281xException for a part of the picture or a wrong byte count, before anything is sent; or when the bus refuses
     */
    public function transmit(int $origin_x, int $origin_y, array $raw_data, ?int $frame_width = null, ?int $frame_height = null): void
    {
        $this->ensureWholePicture($origin_x, $origin_y, $frame_width, $frame_height, count($raw_data));
        $this->showPicture(pack('C*', ...$raw_data));
    }

    /**
     * transmit(), with the picture's bytes at [address, length] spans in this process, in order. They are copied into a
     * buffer of the lights' own with ext-posi's memcpy() and read back from it, so the memory must stay valid until this
     * returns.
     *
     * @param  list<array{0: int, 1: int}>  $spans
     *
     * @throws WS281xException as transmit(); when ext-posi is not loaded; or for a span with no length
     */
    public function transmitFrom(int $origin_x, int $origin_y, array $spans, ?int $frame_width = null, ?int $frame_height = null): void
    {
        $total = 0;

        foreach ($spans as [, $length]) {
            if ($length < 1) {
                throw WS281xException::emptySpan($length);
            }

            $total += $length;
        }

        $this->ensureWholePicture($origin_x, $origin_y, $frame_width, $frame_height, $total);

        if (! function_exists('posi_mem_alloc') || ! function_exists('memcpy') || ! function_exists('posi_mem_read')) {
            throw WS281xException::cannotReadMemory();
        }

        $this->gathered ??= posi_mem_alloc($total);
        $at = 0;

        foreach ($spans as [$address, $length]) {
            memcpy($this->gathered + $at, $address, $length);
            $at += $length;
        }

        $this->showPicture(posi_mem_read($this->gathered, $total));
    }

    /** Frees the buffer a picture in memory was gathered into. */
    public function __destruct()
    {
        if (! is_null($this->gathered)) {
            posi_mem_free($this->gathered);
            $this->gathered = null;
        }
    }

    /** @throws WS281xException for a part of the picture, or a byte count other than the whole picture's */
    private function ensureWholePicture(int $origin_x, int $origin_y, ?int $frame_width, ?int $frame_height, int $given): void
    {
        $frame_width ??= $this->width();
        $frame_height ??= $this->height();

        if ($origin_x !== 0 || $origin_y !== 0 || $frame_width !== $this->width() || $frame_height !== $this->height()) {
            throw WS281xException::wholeFrameOnly($origin_x, $origin_y, $frame_width, $frame_height);
        }

        $expected = $this->width() * $this->height() * 3;

        if ($given !== $expected) {
            throw WS281xException::wrongByteCount($expected, $given);
        }
    }

    /** Each light takes its pixel of a blue, green, red picture as red, green, blue, and the lights show it. */
    private function showPicture(string $picture): void
    {
        $lights = '';

        foreach ($this->props->get('shape')->places as $place) {
            $lights .= strrev(substr($picture, $place * 3, 3))."\x00";
        }

        $this->lights = $lights;
        $this->show();
    }

    /**
     * One light's color, by its number on the string. Nothing is sent until show().
     *
     * @throws WS281xException for a light that is not on the string, a color outside 0 to 255, or a white these lights have no channel for
     */
    public function set(int $light, int $red, int $green, int $blue, int $white = 0): static
    {
        if ($light < 0 || $light >= $this->count()) {
            throw WS281xException::lightNotOnString($light, $this->count());
        }

        $this->lights = substr_replace($this->lights, $this->color($red, $green, $blue, $white), $light * 4, 4);

        return $this;
    }

    /**
     * One light's color, by its column and row in the picture. Nothing is sent until show().
     *
     * @throws WS281xException where the picture has no light, and as set()
     */
    public function setAt(int $x, int $y, int $red, int $green, int $blue, int $white = 0): static
    {
        $light = $this->props->get('shape')->lightAt($x, $y) ?? throw WS281xException::noLightAt($x, $y);

        return $this->set($light, $red, $green, $blue, $white);
    }

    /**
     * @return array{0: int, 1: int, 2: int, 3: int} a light's red, green, blue and white as they were set
     *
     * @throws WS281xException for a light that is not on the string
     */
    public function get(int $light): array
    {
        if ($light < 0 || $light >= $this->count()) {
            throw WS281xException::lightNotOnString($light, $this->count());
        }

        return array_values(unpack('C4', $this->lights, $light * 4));
    }

    /**
     * Every light in one color, shown at once.
     *
     * @throws WS281xException as set(), or when the bus refuses
     */
    public function fill(int $red, int $green, int $blue, int $white = 0): void
    {
        $this->lights = str_repeat($this->color($red, $green, $blue, $white), $this->count());
        $this->show();
    }

    /** Every light dark, shown at once. */
    public function clear(): void
    {
        $this->fill(0, 0, 0);
    }

    /**
     * Sends the colors as they are now set.
     *
     * @throws WS281xException when the bus refuses the frame
     */
    public function show(): void
    {
        $this->present();
    }

    protected function present(?bool $lit = null, ?array $codes = null, ?WS281xColorOrder $order = null): void
    {
        $lit ??= $this->props->get('display_on');
        $codes ??= $this->codes;
        $order ??= $this->props->get('order');

        $channels = $order->channels();
        $drawn = [];

        if ($lit) {
            foreach (str_split($this->lights, 4) as $light) {
                foreach ($channels as $channel) {
                    $drawn[] = $codes[ord($light[$channel])];
                }
            }
        }

        $data = $lit
            ? implode('', $drawn)
            : str_repeat($this->props->get('encoding')->codeOf(0), $this->count() * count($channels));

        $quiet = $this->transport->quiet($this->props->get('latch_us'));

        $this->transport->send($quiet.$data.$quiet);
    }

    protected function codesFor(int $brightness, float $gamma): array
    {
        $encoding = $this->props->get('encoding');
        $codes = [];

        for ($value = 0; $value <= 0xFF; $value++) {
            $codes[] = $encoding->codeOf((int) round(0xFF * (($value / 0xFF) ** $gamma) * ($brightness / 0xFF)));
        }

        return $codes;
    }

    protected function keepCodes(array $codes): void
    {
        $this->codes = $codes;
    }

    /** The lights come up lit and dark: a frame of no color, so a string that held an old picture lets it go. */
    protected function _boot(): void
    {
        $this->setDisplay(true);
    }

    /** @throws WS281xException for a color outside 0 to 255, or a white these lights have no channel for */
    private function color(int $red, int $green, int $blue, int $white): string
    {
        foreach (['red' => $red, 'green' => $green, 'blue' => $blue, 'white' => $white] as $channel => $value) {
            WS281xException::ensureBetween($channel, $value, 0, 0xFF);
        }

        if ($white !== 0 && ! $this->props->get('order')->hasWhite()) {
            throw WS281xException::noWhiteChannel();
        }

        return pack('C4', $red, $green, $blue, $white);
    }
}
