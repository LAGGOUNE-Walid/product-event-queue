# Product Event Queue

A small PHP CLI system for managing products (create/update/delete) that emits a
typed event for every mutation onto a durable, file-backed queue. A separate
worker process drains the queue independently and reports what happened, so
downstream processing never blocks the caller.

## How it works

- **Products** are persisted directly as JSON, one file per product, via
  `App\Storage\Writer` / `Reader`.
- **Events** (`ProductCreated`, `ProductUpdated`, `ProductDeleted`) are typed
  value objects, not arrays. `EventFormatter` turns one into its human-readable
  message; `EventFactory` reconstructs one from its stored JSON.
- **The queue** (`EventQueue`) gives each event its own storage key plus two
  counters (`next_id`, `read_cursor`), so `push()` is O(1) regardless of queue
  depth and never touches another event. `popAll()` streams events instead of
  loading the whole backlog into memory, and only advances the cursor after the
  consumer finishes handling each event — a crash mid-processing reprocesses the
  event on the next drain instead of losing it (at-least-once delivery).
- **Concurrency:** counter reads/writes go through `StreamWriter`, which holds
  an exclusive file lock (`flock`) for the life of the handle, so multiple CLI
  processes racing on `push()` or `popAll()` serialize instead of corrupting
  each other's state.

## Usage

```bash
php cli/product_create.php <id> <name> <price>
php cli/product_update.php <id> <name> <price>
php cli/product_delete.php <id>

php cli/event_worker.php   # drains and prints pending events
```

Example:

```
$ php cli/product_create.php 42 Vacuum 100,00
$ php cli/product_update.php 42 Vacuum 150,00
$ php cli/product_delete.php 42
$ php cli/event_worker.php
Product created: 42 Vacuum 100,00
Product updated: 150,00
Product deleted: 42
```

## Running it

Requires PHP 8.5. Via Docker:

```bash
make composer_install
make run       # runs test_run.php end-to-end
make test      # PHPUnit
make analyse   # PHPStan, level 8
make lint      # PHP_CodeSniffer, PSR-12
make bench     # Writer vs StreamWriter micro-benchmark
```

Or without Docker, once dependencies are installed with `composer install`:

```bash
composer test
composer analyse
composer lint
```

## Project structure

```
src/
  Event/     Event types, the queue, and the formatter
  Product/   Product entity and repository
  Storage/   Generic key/value file storage (Reader/Writer/StreamWriter)
cli/         Entry points
tests/       PHPUnit test suite
bench/       Writer vs StreamWriter micro-benchmark
```
