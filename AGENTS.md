# Agent guidelines — dept-of-scrapyard-robotics/ws281x

## Knowledge Bundle (OKF)

This package ships an Open Knowledge Format bundle at [`.okf/`](.okf/) (excluded from the Composer dist via `.gitattributes` `export-ignore`). Before changing code or advising on this package: read [`.okf/index.md`](.okf/index.md) first, open only the concepts the task needs, prefer `status: stable` over `draft`. When you learn something durable, update the affected concept(s), bump `generated.at`, and append [`.okf/log.md`](.okf/log.md); new or changed concepts stay `status: draft` until a human verifies them. The bundle documents the package, never a session.

Do **not** create `.okf` folders under `src/*` — knowledge for this package lives at the package root only. Catalog, transport and adapter semantics belong to `scrapyard-io/framework`'s bundle; point there, do not restate them here.

## Where this package sits

`ext-chardev` / `ext-ftdi` → `microscrap/scrapyard-*` → `scrapyard-io/framework` (protocol managers, transports, the circuit catalog, `DisplayPanel`) → **`dept-of-scrapyard-robotics/ws281x`** (the lights) → apps.

## Package rules (quick) — 0.12.x

- Composer: `dept-of-scrapyard-robotics/ws281x` **0.12.0**. PHP `~8.4.27||^8.5.12`. Namespace `DeptOfScrapyardRobotics\Displays\WS281x\` → `src/`.
- **Requires split components only**: `gpio/contracts` (^0.12.2, the first with `BGR888`), `gpio/integrated-circuits`, `gpio/nuts-and-bolts`, `venusian-voyager/nuts-and-bolts`, `venusian-voyager/vessel`. Never `scrapyard-io/framework`, `venusian/framework` or any graphics package. Protocol components and adapters are `suggest`; requires follow imports. The package stands alone: it requires and extends no other chip package.
- **One class, every chip.** WS2811, WS2812, WS2812B, WS2813, WS2815 and SK6812 differ in color order, a white channel and data rate; those are settings (`order`, `speed`), never classes.
- **Lights = `Bootable` + `StatesLayout` + `Switchable` + `TransmitsFromMemory`.** Not `WindowAddressable`: the whole string streams every time. Not `RefreshesOnCommand`: lights show on write. `layout()` is `PanelLayout::BGR888`: blue first, the bytes of Topside's `RGB888`. `transmitFrom()` copies the spans into one ext-posi buffer of its own with `memcpy()`, reads the picture back with `posi_mem_read()`, and draws it as `transmit()` does: encoding a frame is the driver's own work, and costs about 1% of the frame's wire time (2.4 ms for 8,192 lights on the Pi 5).
- **A frame is one transaction.** `WS281xSPITransport::send()` records one write into a `Transaction` and runs it with `TransactionRunner`. Never call the bus's own `write()`, never sleep in PHP: the quiet before and after a frame is zero bytes on the line, not a wait.
- **Every frame is checked.** A refused frame throws `writeFailed`. Pictures, light numbers, colors and settings are checked before anything is sent.
- **The factory is the config shape.** `ConjuresOverSPI::spi()` parameters are exactly a `circuits.ws281x.configs.*` entry's keys; `panel` = `WS281xConfiguration`'s ctor args by name through `fromArray()`. `speed` is the lights' data rate; the bus clock is that times the encoding. A shared bus in another mode, or low bit first, is refused.
- **One name per setting.** `settings()` maps a configuration key to its setter; `__get` / `__set` use that map. A setter sends a frame drawn with the new value, then keeps it; a refused frame leaves the old value. A new setting gets its key, its setter, its row there and a test.
- **The shape is the only place that knows where a light sits.** `WS281xShape` maps a light's number to its place in the picture. `transmit()`, `setAt()` and nothing else read it. A new arrangement is a new way to build a shape, never a branch in the panel.
- **Colors are red, green, blue, white everywhere but the wire.** `WS281xColorOrder::channels()` reorders them as a frame is drawn. Brightness and gamma live in the 256 codes a frame is drawn from; `get()` answers what was set.
- **Whole numbers that fit 32 bits.** The stack runs on 32-bit ARM: `WS281xEncoding::codeOf()` never holds more than eleven bits, and `quiet()` multiplies microseconds by kHz.
- **Reach the framework through the container.** 0.12 has no protocol aliases or facades. The factory resolves `gpio.spi` from `ControlPanel::getInstance()`; apps call `app('circuit')->conjure()`.
- **Config** merges under `circuits.ws281x`; publish tag `ws281x-config` → `config/circuits/ws281x.php`. Package defaults are `driver => 'none'`.
- **Exceptions** descend from `GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException` → `GPIOLevelException`.
- Enums int-backed, FULLY UPPERCASE cases. No class constants. `is_null($x)` over `$x === null`.

## Verification

```bash
vendor/bin/pest            # a recording fake bus; no hardware
```

Run it as `.okf/runbooks/testing.md` describes, under PHP 8.4, 8.5 and 8.6 before every commit, in a fresh copy installed from Packagist only, as CI installs it. CI runs those three on Ubuntu 24.04 and nothing else: the suite talks to a fake bus, so another system or a thread-safe build proves nothing about the lights. Suites stay hardware-free: lights are for scratch smoke scripts, never committed and never in `tests/`. `.okf/runbooks/hardware-smoke.md` has the script's shape.

Hardware truth: the 4 WS2812 case lights of a Pironman 5 Max on `pi5`, spidev0.0, driver `native`, watched on 2026-12-20 with the defaults. That Pi's kernel `mipi-dbi-spi` display overlay shares the bus's data-out pin: it must be off while the lights are driven. A 32×8 serpentine-column matrix on the same Pi and bus was watched the same day, at brightness 32. A color, an order or a shape is proven only when someone watched the lights show it.
