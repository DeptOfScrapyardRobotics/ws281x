---
okf_version: "0.2"
---

# dept-of-scrapyard-robotics/ws281x

WS2811, WS2812B and SK6812 addressable lights for `scrapyard-io/framework` 0.12. SPI data-out only, conjured from config, a frame as one transaction, lights set by number or by column and row, a shape that places each light in a picture, `layout()` `BGR888`, pictures from memory for Topside's `WiredPanel`, brightness and gamma in the codes a frame is drawn from.

Read this index first, open only concepts task needs. Every concept `status: draft` until human verifies.

# Concepts

* [Package](overview.md) - WS281x lights for scrapyard-io/framework 0.12 — identity, requires, class shape, errors.
* [Connecting](connecting.md) - conjure() and the spi() factory, data rate and bus clock, sharing a bus, building the transport by hand.
* [The wire](wire.md) - How a light's bit is drawn as bus bits, the two encodings, the quiet around a frame, what a frame costs.
* [Lighting](lighting.md) - set(), setAt(), show(), fill(), transmit() and layout(), what is sent and when.
* [Shapes](shapes.md) - WS281xShape: grids by corner and wiring, lights placed by hand, how a picture reaches the lights.
* [Settings](settings.md) - Properties and setters: display, brightness, gamma, color order.
* [Wiring config](wiring-config.md) - circuits.ws281x keys, how conjure() reads them, how the merge treats an app's configs, publish tag.

# Runbooks

* [Testing](runbooks/testing.md) - the suite on PHP 8.4 to 8.6, NTS and ZTS, what it needs from the framework, and the CI workflow.
* [Hardware smoke](runbooks/hardware-smoke.md) - a scratch script booted through the real provider, and what to watch the lights do.

# Log

* [log.md](log.md)
