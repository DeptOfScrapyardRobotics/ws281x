# ws281x

[![Latest Version on Packagist](https://img.shields.io/packagist/v/dept-of-scrapyard-robotics/ws281x.svg)](https://packagist.org/packages/dept-of-scrapyard-robotics/ws281x)
[![License](https://img.shields.io/packagist/l/dept-of-scrapyard-robotics/ws281x.svg)](LICENSE)

Drive WS2811, WS2812, WS2812B, WS2813, WS2815 and SK6812 addressable lights from PHP over SPI, using the ScrapyardIO GPIO framework.

`dept-of-scrapyard-robotics/ws281x` draws each light's data on an SPI bus's data-out line. Describe the wiring in a config file, ask the circuit catalog for the lights, and light them one at a time by number, by column and row, or by sending a whole picture the way a display panel takes one. A strip, a ring and a matrix wired back and forth are the same class with a different shape.

```
ext-chardev / ext-ftdi                   1:1 kernel and libftdi calls
  → microscrap/scrapyard-linux | -ftdi   the `native` and `ftdi` drivers
    → scrapyard-io/framework             protocol managers, transactions, the circuit catalog
      → dept-of-scrapyard-robotics/ws281x   ← this package
```

## Requirements

- PHP 8.4, 8.5 or 8.6, thread-safe or not (8.4.27 or 8.5.12 at least, the framework's floor)
- A Venusian 0.12 application with the `scrapyard-io/framework` 0.12 components (`gpio/spi`, `gpio/integrated-circuits`), `gpio/contracts` 0.12.2 or later, the first with `PanelLayout::BGR888`
- ext-posi, for `transmitFrom()` only: lighting by number, by place or with `transmit()` needs no extension
- An adapter for your hardware:
  - `microscrap/scrapyard-linux` (driver `native`) for a Raspberry Pi or other Linux board
  - `microscrap/scrapyard-ftdi` (driver `ftdi`) for FTDI boards such as the FT232H

No graphics package is needed.

## Wiring

The first light's data-in goes to the bus's data-out pin (MOSI; GPIO10 on a Raspberry Pi's SPI bus 0). The bus's clock and chip select are not wired to the lights. Everything a bus sends on that pin reaches the lights, so give them a bus of their own.

## Installation

```bash
composer require dept-of-scrapyard-robotics/ws281x
```

The service provider is discovered automatically. It merges the package's wiring config under `circuits.ws281x` and registers the lights with the circuit catalog. To publish the config into your app, run:

```bash
php computer vendor:publish --tag=ws281x-config
```

That writes `config/circuits/ws281x.php` with `driver => 'none'` until you fill in your bench.

## Quick start

A strip of 60 WS2812B lights on a Raspberry Pi's SPI bus 0:

```php
// config/circuits/ws281x.php
return [
    'default_config' => 'spi',
    'configs' => [
        'spi' => [
            'driver' => 'native',
            'device' => 0,
            'chip_select' => 0,
            'speed' => 800_000,
            'panel' => ['width' => 60],
        ],
    ],
];
```

```php
$lights = app('circuit')->conjure('ws281x');   // connected and booted: every light dark

$lights->fill(0, 0, 255);                       // all blue, shown at once

$lights->set(0, 255, 0, 0)                      // the first light red
    ->set(59, 0, 255, 0)                        // the last one green
    ->show();                                   // nothing is sent until here
```

## Connecting

`conjure('ws281x')` reads `circuits.ws281x`, picks `default_config` (or the config you name), and calls the `spi()` factory with that entry's keys. You can call `spi()` directly too. Either way you get booted lights unless you pass `boot_now: false`.

```php
use DeptOfScrapyardRobotics\Displays\WS281x\WS281x;

$lights = WS281x::spi('ftdi', 'ft232h', panel: ['width' => 24]);
```

`speed` is the rate the lights read their data at, in bits a second: 800 000 for every chip named above, 400 000 for a WS2811 in its low-speed mode. The factory clocks its chip select at that rate times the encoding, 3.2 MHz by default, whatever the bus runs at. A bus that isn't connected yet is opened in `mode` (0 by default) at that clock. One your app already connected is shared as it is, and is refused if it runs in another mode or sends the low bit of a byte first.

### Building the transport yourself

```php
use DeptOfScrapyardRobotics\Displays\WS281x\Transports\WS281xSPITransport;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281x;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281xConfiguration;

$spi = app('gpio.spi')->driver('native')->connectTo(0)->register()->device(0, 0);

$lights = new WS281x(new WS281xSPITransport($spi, 3_200_000), new WS281xConfiguration(width: 60), boot_now: true);
```

`WS281xSPITransport` takes the bus clock in Hz and sets it on its chip select.

## Lights configuration

A config entry's `panel` array, or `new WS281xConfiguration(...)`, describes the lights. Every key is optional. An unknown key throws, naming it.

| Key | Default | Meaning |
|---|---|---|
| `width` | 8 | pixels across the picture: the number of lights on a strip |
| `height` | 1 | pixels down it: 1 for a strip |
| `order` | `WS281xColorOrder::GRB` | the order the lights read their colors in |
| `corner` | `WS281xCorner::TOP_LEFT` | where the first light of a grid sits |
| `wiring` | `WS281xWiring::ROWS` | how the string runs across a grid from that corner |
| `map` | `null` | `[x, y]` for each light, for lights that are no full grid |
| `brightness` | 255 | 0 to 255; every color is scaled by it |
| `gamma` | 1.0 | above 0; 1.0 sends colors as given |
| `encoding` | `WS281xEncoding::FOUR_BITS` | how many bus bits draw one bit of a light |
| `latch_us` | 300 | microseconds the line is held low before and after a frame |

### Color order

`WS281xColorOrder` has `RGB`, `RBG`, `GRB`, `GBR`, `BRG`, `BGR`, and for lights with a white, `RGBW` and `GRBW`. A WS2812B reads green first, which is the default. Colors are always given as red, green, blue and white; the order only changes what goes on the wire.

### Shapes

The lights are one string, numbered in the order the data reaches them. The shape says where each one sits in the picture.

A grid is described by the corner its first light sits in and the way the string runs from there:

| `WS281xWiring` | The string runs |
|---|---|
| `ROWS` | row after row, every row in the same direction |
| `SERPENTINE_ROWS` | row after row, each row back the way the last one came |
| `COLUMNS` | column after column, every column in the same direction |
| `SERPENTINE_COLUMNS` | column after column, each column back the way the last one came |

A 16×16 matrix whose first light is at the bottom left and whose string runs up and down the columns:

```php
'panel' => [
    'width' => 16,
    'height' => 16,
    'corner' => WS281xCorner::BOTTOM_LEFT,
    'wiring' => WS281xWiring::SERPENTINE_COLUMNS,
],
```

Lights that are no full grid are placed by hand with `map`: each light's column and row, in wired order. A place may hold no light; none may hold two. Four lights at the middle of each edge of a 3×3 picture, clockwise from the top:

```php
'panel' => ['width' => 3, 'height' => 3, 'map' => [[1, 0], [2, 1], [1, 2], [0, 1]]],
```

### Encoding

A light reads a bit by how long its data line stays high, so each of its bits goes out as several bus bits:

| `WS281xEncoding` | A zero, a one | Bus clock at 800 kHz | High time of a zero, of a one |
|---|---|---|---|
| `FOUR_BITS` | `1000`, `1110` | 3.2 MHz | 312 ns, 937 ns |
| `THREE_BITS` | `100`, `110` | 2.4 MHz | 417 ns, 833 ns |

`FOUR_BITS` is the default: its 312 ns zero sits inside the 220 to 380 ns the later WS2812B datasheets (V5 and V6) give for it. `THREE_BITS` sends a quarter fewer bytes and suits lights that take a 417 ns zero.

A frame begins and ends with `latch_us` of the line held low. The later WS2812B datasheets ask for more than 280 µs before the lights take a frame; the earlier ones asked for more than 50 µs.

## Lighting

| Call | What it does | When it is sent |
|---|---|---|
| `set($light, $red, $green, $blue, $white = 0)` | one light's color, by its number on the string | at `show()` |
| `setAt($x, $y, $red, $green, $blue, $white = 0)` | one light's color, by its column and row | at `show()` |
| `get($light)` | `[$red, $green, $blue, $white]` as they were set | never |
| `show()` | sends the colors as they are now set | now |
| `fill($red, $green, $blue, $white = 0)` | every light in one color | now |
| `clear()` | every light dark | now |
| `count()` | how many lights are on the string | never |

Colors are 0 to 255. A white on lights whose color order has none is refused. `set()` and `setAt()` return the lights, so they chain.

```php
$lights->setAt(0, 0, 255, 255, 255)->setAt(15, 15, 255, 0, 0)->show();
```

A frame is every light, sent as one write in one transaction: 12 bus bytes a light with `FOUR_BITS` and three colors, plus the quiet at each end.

## As a display panel

The lights implement the framework's `DisplayPanel`, `StatesLayout`, `Switchable` and `TransmitsFromMemory`. `layout()` is `PanelLayout::BGR888`: three bytes a pixel, blue, green, then red, rows top to bottom and pixels left to right. That is the byte order of Topside's `RGB888`, which a muxer makes from what a painter paints.

```php
// a 16×16 picture: 768 bytes
$lights->transmit(0, 0, $bytes);
```

`transmit()` gives each light the pixel at its place, reorders the colors for the lights, and shows the picture at once. A pixel where a hand-placed shape has no light is dropped, and a white channel stays dark. The lights have no window to address, so the origin must be (0, 0) and the size the whole picture; the bytes must fill it exactly. Anything else is refused before a byte goes out.

`transmitFrom(0, 0, $spans)` takes the same picture already in memory in this process, as `[address, length]` spans in order, such as a muxer's frame handed over by Topside's `WiredPanel`. The driver copies them into a buffer of its own with ext-posi's `memcpy()`, reads the picture back, and sends it exactly as `transmit()` would. It needs ext-posi loaded, and refuses without it before anything is sent. The memory must stay valid until the call returns.

They are not `WindowAddressable` or `RefreshesOnCommand`.

## Settings

Every setting that can change on running lights is a property under its configuration key. Reading it returns what the driver last sent, and assigning it sends a frame drawn with the new value and then keeps it:

```php
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xColorOrder;

$lights->display_on = false;                 // every light dark; the colors are kept
$lights->display_on = true;                  // and come back
$lights->brightness = 64;
$lights->gamma = 2.2;
$lights->order = WS281xColorOrder::RGB;
```

That covers `display_on`, `brightness`, `gamma` and `order`. The setters behind them, `setDisplay()`, `setBrightness()`, `setGamma()` and `setColorOrder()`, are public too, with `displayOn()` and `displayOff()`. A setting whose frame the bus refuses keeps its old value. While `display_on` is false, `show()` sends dark lights.

`get()` always answers the colors as they were set: brightness and gamma change only what goes on the wire.

## Errors

Everything throws `WS281xException`, which descends from `GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException`.

Every frame is checked. One the bus refuses throws `writeFailed`. The lights answer nothing, so a string that isn't there can't be told from one that is.

| Factory | When |
|---|---|
| `notConnected` | the protocol driver handed back no bus |
| `invalidSpiMode` | `mode` isn't 0 to 3 |
| `invalidDataRate` | `speed` below 1 bit a second |
| `invalidClock` | a transport built with a bus clock below 1 Hz |
| `wrongSpiMode` | the bus is already open in a different mode than configured |
| `wrongBitOrder` | the bus is already open low bit first |
| `writeFailed` | the bus did not take the frame |
| `busCannotSend` | the bus cannot perform the write at all; nothing was sent |
| `wholeFrameOnly`, `wrongByteCount` | a picture that is a part of the whole, or whose bytes don't fill it |
| `lightNotOnString`, `noLightAt` | a light number past the string, or a place with no light |
| `noWhiteChannel` | a white on lights whose color order names three colors |
| `noLights`, `lightHasNoPlace`, `lightOutsidePicture`, `placeTakenTwice` | a `map` that cannot be placed |
| `invalidGamma` | a gamma that is not above 0 |
| `invalidProperty` | an unknown property, configuration key or `panel` key |

A number outside its range throws, naming the setting and the range.

## Configuration file

`config/circuits/ws281x.php`:

| Key | Default | Meaning |
|---|---|---|
| `default_config` | `'spi'` | which entry under `configs` `conjure()` uses |
| `configs.<name>.protocol` | the entry's name | `spi`, so an app can keep `shelf` and `desk` lights |
| `configs.spi.driver` | `'none'` | SPI adapter: `native` or `ftdi` |
| `configs.spi.device` | `''` | SPI bus number, or `ft232h` |
| `configs.spi.chip_select` | `0` | chip select |
| `configs.spi.mode` | `0` | SPI mode |
| `configs.spi.speed` | `800_000` | the lights' data rate in bits a second |
| `configs.*.panel` | 8×1 | `WS281xConfiguration`'s arguments by name |
| `configs.*.boot_now` | `true` | boot during `conjure()` |

The provider's merge keeps an app's `configs` whole: an app that sets any config entry sets all of that entry.

## Testing

```bash
composer install
vendor/bin/pest
```

The suite runs against a recording fake bus, so it needs no hardware.

## Security

The driver writes light data to hardware the PHP process can open. See [SECURITY.md](SECURITY.md) for the support policy and how to report a vulnerability.

## License

MIT. See [LICENSE](LICENSE).
