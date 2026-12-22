---
type: Configuration
title: Wiring config
description: circuits.ws281x config keys, how conjure() reads them, how the provider's merge treats an app's configs, and the ws281x-config publish tag.
resource: config/ws281x.php
tags: [config, circuits, publish, provider, conjure]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-20T03:45:00Z }
sources:
  - id: provider
    resource: src/Providers/WS281xServiceProvider.php
    title: WS281xServiceProvider
  - id: config
    resource: config/ws281x.php
    title: ws281x config
  - id: tests
    resource: tests/Providers/WS281xServiceProviderTest.php
    title: provider tests
---

# Merge + publish

`register()`: `config/ws281x.php` → `circuits.ws281x`; app values win. `boot()`: tag `ws281x-config` → `config/circuits/ws281x.php`; `circuit` bound → `addCircuit('ws281x', WS281x::class)`.[^provider]

The merge is one level deep: an app that sets `configs` keeps its `configs` whole and takes only `default_config` from the package. An app's config entry therefore names every key it needs; a key it leaves out falls to the factory's own default, not to the package file.[^tests]

# Schema

| Key | Default |
|---|---|
| `default_config` | `'spi'` |
| `configs.<name>.protocol` | the config's name |
| `configs.spi.driver` / `device` | `'none'` / `''` |
| `configs.spi.chip_select` | 0 |
| `configs.spi.mode` | 0 |
| `configs.spi.speed` | 800 000: the lights' data rate in bits a second, not the bus clock |
| `configs.*.panel` | `{width: 8, height: 1}`; `WS281xConfiguration`'s constructor arguments by name |
| `configs.*.boot_now` | true (factory default) |

`panel` keys: `width`, `height`, `order`, `corner`, `wiring`, `map`, `brightness`, `gamma`, `encoding`, `latch_us`.[^config] Enum settings are given as the enum's case, as in a PHP config file.

# Related

* [connecting](/connecting.md) · [shapes](/shapes.md) · [settings](/settings.md)

[^provider]: WS281xServiceProvider
[^config]: ws281x config
[^tests]: provider tests
