---
type: Package
title: dept-of-scrapyard-robotics/ws281x
description: WS281x lights for scrapyard-io/framework 0.12 — identity, requires, class shape, errors.
resource: composer.json
tags: [ws2811, ws2812b, sk6812, neopixel, addressable-led, spi, package]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-20T09:40:00Z }
sources:
  - id: composer
    resource: composer.json
    title: Package manifest
  - id: lights
    resource: src/WS281x.php
    title: WS281x
  - id: api
    resource: src/Concerns/WS281xAPI.php
    title: WS281xAPI
  - id: transport
    resource: src/Transports/WS281xSPITransport.php
    title: WS281xSPITransport
  - id: exception
    resource: src/WS281xException.php
    title: WS281xException
---

# Identity

| Field | Value |
|---|---|
| Composer | `dept-of-scrapyard-robotics/ws281x` **0.12.0**, alias `dev-main` → `0.12.x-dev` |
| PHP | `~8.4.27\|\|^8.5.12` |
| Namespace | `DeptOfScrapyardRobotics\Displays\WS281x\` → `src/` |
| Provider | `Providers\WS281xServiceProvider` (`extra.venusian.providers`) |
| Catalog slug | `ws281x` |
| Chips | WS2811, WS2812, WS2812B, WS2813, WS2815, SK6812: one class, told apart by `order` and `speed` |

# Requires

Split components only, no graphics package.[^composer]

| Package | Why |
|---|---|
| `gpio/contracts` ^0.12.2 | `SPITransport`, `Transaction`, `PanelLayout`, the panel contracts; exception root |
| `gpio/integrated-circuits` ^0.12.0 | `Bootable` |
| `gpio/nuts-and-bolts` ^0.12.0 | `TransactionRunner` |
| `venusian-voyager/nuts-and-bolts` | `ServiceProvider` |
| `venusian-voyager/vessel` | `ControlPanel`: `spi()` resolves `gpio.spi` |

`layout()` answers `PanelLayout::BGR888`, blue first, a case added to `gpio/contracts` with this package and first released in 0.12.2, hence that floor ([testing](/runbooks/testing.md)).

Suggests: `ext-posi` (for `transmitFrom()`), `gpio/spi`, `microscrap/scrapyard-linux` (driver `native`), `microscrap/scrapyard-ftdi` (driver `ftdi`).

# Shape

| Piece | What it holds |
|---|---|
| `WS281x` | the colors, `set()` / `setAt()` / `get()` / `show()` / `fill()` / `clear()`, `transmit()`, `layout()`, drawing a frame[^lights] |
| `Concerns\WS281xAPI` | the run-time settings, their properties and setters[^api] |
| `Concerns\ConjuresOverSPI` | the `spi()` factory |
| `WS281xConfiguration` | picture size, shape, order, brightness, gamma, encoding, latch; `fromArray()`, `get()`, `set()` |
| `WS281xShape` | each light's place in the picture |
| `Transports\WS281xSPITransport` | the chip select's clock, the quiet bytes, one frame as one transaction[^transport] |
| `Enums\` | `WS281xColorOrder`, `WS281xEncoding`, `WS281xDataRate`, `WS281xCorner`, `WS281xWiring` |

Contracts: `Bootable` + `StatesLayout` + `Switchable` + `TransmitsFromMemory`, children of `DisplayPanel`. Not `WindowAddressable` or `RefreshesOnCommand`. `transmitFrom()` gathers its spans with ext-posi ([lighting](/lighting.md)).

Build: `conjure('ws281x')` / `WS281x::spi(...)` → booted lights. By hand: `new WS281x(WS281xSPITransport, WS281xConfiguration, bool $boot_now = false)`. A boot is one frame of dark lights, and leaves `display_on` true. The package holds no pin and no bus of its own: there is nothing to close.

The lights answer nothing: absent lights boot without error.

# Errors

`WS281xException` → `CircuitException` → `GPIOLevelException`.[^exception]

| Factory | When |
|---|---|
| `notConnected` | no bus |
| `invalidSpiMode`, `invalidDataRate`, `invalidClock` | refused before the bus is touched |
| `wrongSpiMode`, `wrongBitOrder` | a shared bus in another mode, or low bit first |
| `writeFailed` | the bus refused the frame |
| `busCannotSend` | the bus cannot perform the write; nothing sent |
| `wholeFrameOnly`, `wrongByteCount` | a part of a picture, or bytes that do not fill it; nothing sent |
| `lightNotOnString`, `noLightAt`, `noWhiteChannel` | a light or a channel that is not there |
| `noLights`, `lightHasNoPlace`, `lightOutsidePicture`, `placeTakenTwice` | a `map` that cannot be placed |
| `invalidGamma`, `ensureBetween`, `invalidProperty` | as named |

# Related

* [connecting](/connecting.md) · [the wire](/wire.md) · [lighting](/lighting.md) · [shapes](/shapes.md) · [settings](/settings.md) · [hardware smoke](/runbooks/hardware-smoke.md)

[^composer]: Package manifest
[^lights]: WS281x
[^api]: WS281xAPI
[^transport]: WS281xSPITransport
[^exception]: WS281xException
