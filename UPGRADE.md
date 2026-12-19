# Upgrade guide

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5** and runs on 8.6. Stored data does not change shape for ordinary keys.
Everything below is announced in 2.1.0, so a 2.1 install shows you what to change before you move.

### Removed

| 2.x | 3.0.0 |
|---|---|
| `preserveNulls()` (deprecated since 2.0.0) | `withPreserveNulls()`: same arguments, same result |

### Changed

- **Numeric keys.** Only a plain integer key (`'0'`, `'7'`, `'42'`, no leading zero, no sign, no
  space) is stored as an int. `'08'`, `'1e3'`, `' 7'` and `'1.5'` stay strings; in 2.x they became
  `8`, `1000`, `7` and `1`. Code that wrote such a key and read it back by its int form must read
  it by the string.
- **`DataInterface`** gains `getFloat()`, which `Data` has since 2.0.4. A class that implements the
  interface without extending `Data` must add it.

### Also in 3.0.0

- `declare(strict_types=1)` in every file, full parameter and return types.
- PHPUnit 13 for the package's own tests.

Kept as they are: a dot in a key is a level separator, in `sets()` as in `set()`; a merged null
leaves the current value unless `withPreserveNulls()` is on.
