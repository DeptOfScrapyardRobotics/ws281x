---
type: Runbook
title: Testing
description: The suite on a fake bus, what it needs from the framework, running it on each PHP, and CI on Ubuntu.
tags: [testing, pest, ci]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-22T18:30:00Z }
sources:
  - id: pest
    resource: tests/Pest.php
    title: tests/Pest.php
  - id: workflow
    resource: .github/workflows/tests.yml
    title: CI workflow
  - id: composer
    resource: composer.json
    title: Package manifest
---

# Rule

A recording fake bus (`tests/Support`); no hardware. `FakeSPITransport` keeps every write whole and counts chip selects. `ws281xRead()` reads a frame back the way the lights read it: the quiet taken off each end, every group of bus bits turned back into the bit it draws; a group that draws no bit fails the test.[^pest] Encodings are also pinned byte for byte.

# What it needs

`layout()` answers `PanelLayout::BGR888`, so the suite loads only against `gpio/contracts` 0.12.2 or later, which `composer.json` requires.[^composer] The three tests of a picture in memory run where ext-posi is loaded; the one of its absence runs where it is not. Run the suite with the Homebrew PHP binaries, which have ext-posi (`php8.4-posi` and its kin from the php-io-extensions tap), not a PHP on `PATH` that lacks it.

* With a release of `gpio/contracts` that carries it on Packagist: `composer update`, then `vendor/bin/pest`, both with the PHP under test.
* Before that release: a scratch copy of the package whose `composer.json` gains a `path` repository for the framework's `src/GeneralPurposeIO/Contracts`, so `gpio/contracts` resolves to the working tree. The path repository lives only in the scratch copy; this repo's `composer.json` never names one.

A release covers PHP 8.4, 8.5 and 8.6. Composer resolves for the PHP that runs it, so update again when the series changes.

Afterwards delete `vendor/` and `composer.lock`: the repo keeps neither. Make a scratch copy from the working tree (rsync or cp), not `git archive`: `.gitattributes` export-ignores `tests/`, so an archive has no suite.

# CI

`.github/workflows/tests.yml` is the workflow the published packages share: Ubuntu 24.04, PHP 8.4, 8.5 and 8.6 from packages.sury.org, with `php<series>-posi` from the php-io-extensions apt repository. The suite talks to a fake bus, so another system or a thread-safe build proves nothing about the lights.[^workflow]

* It runs on branch pushes, pull requests and by hand. A tag starts nothing.
* A newer push to the same branch cancels the run before it.
* A push to `main` looks for a finished, green push run of the development branch on the exact same commit and, finding one, skips the matrix. Anything else runs it in full.
* Every job checks ext-posi is loaded, so the memory tests run in every job; only the test of its absence is skipped.
* It installs from Packagist, so it is green from `gpio/contracts` 0.12.2 on.

# Related

* [hardware smoke](/runbooks/hardware-smoke.md)

[^pest]: tests/Pest.php
[^workflow]: CI workflow
[^composer]: Package manifest
