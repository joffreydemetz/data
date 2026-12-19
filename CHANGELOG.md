# Changelog

All notable changes to `jdz/data`. Versions follow [semver](https://semver.org/): a major drops
a PHP version or breaks an API, a minor adds or deprecates, a patch fixes.

## 2.1.0 — 2026-12-19

Compatibility release: PHP >= 8.2 kept, tested on PHP 8.2 to 8.6 with zero deprecations.

### Fixed

- `getBool()` reads a value the same on every PHP version. PHP 8.6's `trim()` also strips a form
  feed, so `"yes\f"` was `true` on 8.6 and `false` before; it is `false` everywhere now.

### Documented

- A key is a path: a dot in a key splits it into levels in `sets()` as in `set()`
  (`'example.com' => 'x'` is stored as `'example' => ['com' => 'x']`), and a key PHP reads as a
  number is stored as an int (`'7'`, `' 7'`, `'08'`, `'1e3'`). Pinned by tests.
- `sets()` in merge mode: a null leaves the current value unless `withPreserveNulls()` is on.
- `getBool()`: any non-empty array, `1.9` and `'1abc'` are `true` (their `intval()` is 1).
- `preserveNulls()`: deprecated since 2.0.0, removed in 3.0.0. What 3.0.0 changes is listed in
  [UPGRADE.md](UPGRADE.md).

### Tests

- `failOnDeprecation` in `phpunit.xml`.

## 2.0.4 — 2026-10-11

- `getBool()` also reads `'true'`, `'yes'`, `'on'` (any case) as `true`; an explicit empty array in
  `sets()` replaces the list (a merge could not empty one); new `getFloat()`.

## 2.0.3 — 2026-10-10

- `has('0')` finds the key; `erase()` removes a key holding a preserved null; `set()` through a
  scalar at a numeric key replaces it instead of a TypeError.

## 2.0.2 — 2026-04-09

- PHP >= 8.2; PHPUnit 11.

## 2.0.1 — 2026-02-20

- `JDZ\Utils\DataInterface`, implemented by `Data`.

## 2.0.0 — 2025-12-03

- Mutators (`set`, `sets`, `def`, `erase`) are typed `: self` for chaining; `withPreserveNulls()`
  replaces `preserveNulls()` (kept as a deprecated alias); tests and examples added.
