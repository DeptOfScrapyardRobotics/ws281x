---
type: Guide
title: Connecting WS281x lights
description: conjure() and the spi() factory, data rate and bus clock, sharing a bus, building the transport by hand.
tags: [spi, transport, conjure, clock, ft232h, spidev]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-20T03:45:00Z }
sources:
  - id: factory
    resource: src/Concerns/ConjuresOverSPI.php
    title: ConjuresOverSPI
  - id: transport
    resource: src/Transports/WS281xSPITransport.php
    title: WS281xSPITransport
  - id: conjure-tests
    resource: tests/Factories/ConjureTest.php
    title: conjure tests
---

# Wiring

First light's data-in → the bus's data-out (MOSI). Clock and chip select are not wired to the lights. Whatever the bus sends on that pin reaches them, for any chip select: the lights want a bus of their own.

# conjure

`app('circuit')->conjure('ws281x')` → `WS281x::spi()` with the config entry's keys.[^factory]

`spi(string $driver, string|int $device, int $chip_select = 0, int $mode = 0, int $speed = 800_000, array $panel = [], bool $boot_now = true)`

1. `mode` outside 0 to 3 → `invalidSpiMode`; `speed` below 1 → `invalidDataRate`. Nothing opened.
2. `WS281xConfiguration::fromArray($panel)`: an unknown key or a bad value throws. Nothing opened.
3. Bus clock = `speed` × the encoding's bus bits ([the wire](/wire.md)).
4. `gpio.spi` driver from `ControlPanel`. A bus already connected is shared as it is; one that is not is opened in `mode` at the bus clock.
5. No transport → `notConnected`. A shared bus in another mode → `wrongSpiMode`; low bit first → `wrongBitOrder`.
6. `new WS281xSPITransport($spi, $clock)` sets the chip select's own clock, whatever the bus runs at.[^transport]
7. Booted unless `boot_now` is false.

Pinned by the conjure tests: clock per data rate and encoding, a shared bus at another speed keeping its own, the two refusals, nothing opened on a bad config.[^conjure-tests]

# By hand

`new WS281x(new WS281xSPITransport($spi, 3_200_000), new WS281xConfiguration(width: 60), boot_now: true)`. The transport takes the bus clock in Hz, not the data rate; below 1 Hz → `invalidClock`.

# Related

* [wiring config](/wiring-config.md) · [the wire](/wire.md)

[^factory]: ConjuresOverSPI
[^transport]: WS281xSPITransport
[^conjure-tests]: conjure tests
