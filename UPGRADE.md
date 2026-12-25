# Upgrade guide

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5** and runs on 8.6. Data under ordinary string keys keeps its shape.
On PHP 8.2 to 8.4, stay on the 2.1 line (`^2.1`): it still gets fixes.

### Removed

| 2.x | 3.0.0 |
|---|---|
| `preserveNulls()` (deprecated since 2.0.0) | `withPreserveNulls()`: same arguments, same result |

### Changed

- **Numeric keys.** Keys follow PHP's own array rule: a plain integer (`'0'`, `'7'`, `'-5'`) is stored
  as an int, everything else stays the string it is. In 2.x `'08'`, `'1e3'`, `' 7'` and `'+7'` became
  `8`, `1000`, `7` and `7`. Code that wrote such a key and read it back by its int form must read it by
  the string.
- **Top-level int keys in a merging `sets()`** are kept. In 2.x plain values there were renumbered:
  `sets([7 => 'x'])` was stored at `0`, and `sets(['a', 'b'])->sets(['c'])` gave `a, b, c`; it gives
  `c, b` now, as a list one level down always did. To add to a list, read it, append and set it back.
- **`DataInterface`** gains `getFloat()`, which `Data` has since 2.0.4. A class that implements the
  interface without extending `Data` must add it.

### Also in 3.0.0

- `declare(strict_types=1)` in every file. It applies to the package's own code: how your code calls it
  does not change.
- PHPUnit 13 for the package's own tests.

Kept as they are: a dot in a key is a level separator, in `sets()` as in `set()`; a merged null
leaves the current value unless `withPreserveNulls()` is on.
