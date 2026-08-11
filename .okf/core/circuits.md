---
type: Module
title: Circuits integration
description: Catalog registration, ws281x:make-profile, and provider wiring.
resource: src/WS281xServiceProvider.php
tags: [circuits, catalog, profile, workshop]
generated: { by: cursor-agent/grok-4.5, at: "2026-08-11T20:55:00Z" }
verified: { by: null, at: null }
status: draft
sources:
  - id: provider
    resource: src/WS281xServiceProvider.php
    title: WS281xServiceProvider
  - id: catalog
    resource: src/Enums/Ws281xCatalogIc.php
    title: Ws281xCatalogIc
  - id: console-enum
    resource: src/Enums/Ws281xConsoleCommand.php
    title: Ws281xConsoleCommand
  - id: make-profile
    resource: src/Console/Ws281xMakeProfileCommand.php
    title: ws281x:make-profile
---

# Role

This package owns the WS281x chip drivers and registers four shapes with gpio-framework Circuits. Registry / fluent / profile semantics live in `scrapyard-io/gpio-framework`.

# Catalog

Fixed slugs (corrected from the old `w281x-*` typo):[^catalog]

| Enum case | Slug | Class |
|-----------|------|-------|
| `STRIP` | `ws281x-strip` | `LedStrip` |
| `JEWEL` | `ws281x-jewel` | `LedJewel` |
| `RING` | `ws281x-ring` | `LedRing` |
| `GRID` | `ws281x-grid` | `LedGrid` |

On `boot()`:[^provider]

```php
Circuit::addCircuit(Ws281xCatalogIc::STRIP->value, LedStrip::class);
// … JEWEL, RING, GRID

$maker = Ws281xConsoleCommand::MAKE_PROFILE->value; // 'ws281x:make-profile'
foreach (Ws281xCatalogIc::cases() as $ic) {
    Circuit::registerProfileCommand($ic->value, $maker);
}
```

MagicAlias: `GeneralPurposeIO\Core\MagicAliases\Circuit`.[^provider]

# Profiles

```bash
workshop vendor:publish --tag=gpio-circuits-config
workshop circuit:make-profile
workshop ws281x:make-profile
```

`ws281x:make-profile` uses `ScaffoldsCircuitProfiles` + `CircuitAttributeInspector`.[^make-profile][^console-enum]

# Related

* [WS281x LEDs](ws281x.md)
* [Package (0.7)](../orientation/package.md)

[^provider]: WS281xServiceProvider
[^catalog]: Ws281xCatalogIc
[^console-enum]: Ws281xConsoleCommand
[^make-profile]: ws281x:make-profile
