---
type: Module
title: Package (0.7)
description: dept-of-scrapyard-robotics/ws281x Composer identity, namespace, and discovery.
resource: composer.json
tags: [orientation, package, 0.7, ws281x]
generated: { by: cursor-agent/grok-4.5, at: "2026-08-11T20:55:00Z" }
verified: { by: null, at: null }
status: draft
sources:
  - id: composer
    resource: composer.json
    title: Package composer.json
  - id: provider
    resource: src/WS281xServiceProvider.php
    title: WS281xServiceProvider
  - id: gitattributes
    resource: .gitattributes
    title: Dist export-ignore
---

# Identity

| Field | Value |
|-------|-------|
| Composer | `dept-of-scrapyard-robotics/ws281x` **0.7.0** |
| PHP | `^8.4\|^8.5\|^8.6` |
| Namespace | `DeptOfScrapyardRobotics\Actuators\WS281x\` → `src/` |
| Provider | `DeptOfScrapyardRobotics\Actuators\WS281x\WS281xServiceProvider` (package root) |
| Catalog slugs | `ws281x-strip`, `ws281x-jewel`, `ws281x-ring`, `ws281x-grid` |

# Requires

| Package | Constraint |
|---------|------------|
| `fabricate/nuts-and-bolts` | `^0.7.0` |
| `gpio/circuits` | `^0.7.0` |
| `gpio/contracts` | `^0.7.0` |
| `gpio/spi` | `^0.7.0` |
| `waveforms/contracts` | `^0.7.0` |

Suggested (optional): `microscrap/spi` at `^0.7.0`.[^composer]

# Discovery

`extra.scrapyard-io.providers` lists `WS281xServiceProvider`. That provider registers four catalog ICs and wires `ws281x:make-profile` into `circuit:make-profile`.[^provider]

# Dist

`.okf/` and `AGENTS.md` are `export-ignore` — Composer dist tarballs omit them.[^gitattributes]

# Related

* [WS281x LEDs](../core/ws281x.md)
* [Circuits integration](../core/circuits.md)

[^composer]: Package composer.json
[^provider]: WS281xServiceProvider
[^gitattributes]: Dist export-ignore
