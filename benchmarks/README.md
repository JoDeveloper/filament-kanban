# Measuring board performance

The benchmark runs the same fixtures and assertions with both versions of the board. Each operation gets two warmups followed by nine timed samples. The table reports the median of three run medians. Timings are local measurements, not thresholds for CI.

| Operation | 1.0.2 | 1.1.0 | Change |
| --- | ---: | ---: | ---: |
| Group 2,000 Eloquent records into 8 statuses | 80.519 ms | 4.198 ms | 19.2× faster |
| Swap two neighbors in a sorted list of 500 | 33.588 ms | 0.670 ms | 50.1× faster |
| SQL statements for the swap | 500 | 3 | 1 read and 2 writes |
| Livewire mount and render of 500 title-only cards | 45.087 ms | 30.226 ms | 33% less time |

Both runs used PHP 8.4.28 with OPcache, Laravel 12.78.0, Filament 4.17.7, Livewire 3.8.15, Spatie Eloquent Sortable 5.1.1 and SQLite in memory.

- **Grouping** uses preloaded models with string statuses. The fixture checks that all eight columns contain 250 records. Boards overriding `filterRecordsByStatus()` retain their custom filtering logic.
- **Sorting** calls `onSortChanged()` with the complete ID list and swaps positions 250 and 251 on each iteration. It verifies the persisted order, then counts SQL in a separate swap. Gaps or longer moves can require more writes.
- **Rendering** runs `Livewire::test(...)->html()`, including the database query, hydration and Blade rendering. It excludes HTTP transport, browser work and application-specific hooks. Only 1.1.0 supports the metadata fixture, so its timing has no comparable 1.0.2 baseline.

## Reproduce

Use a disposable Git checkout with the 1.0.2 tag and PHP 8.4. Select the Filament 4 dependency set used by both versions. The following Composer commands modify the checkout's development constraints.

```bash
composer require --no-update 'filament/filament:^4.1' 'livewire/livewire:^3.6'
composer require --dev --no-update 'laravel/framework:12.*' 'orchestra/testbench:10.*' \
    'pestphp/pest:^3' 'pestphp/pest-plugin-arch:^3' \
    'pestphp/pest-plugin-laravel:^3' 'pestphp/pest-plugin-livewire:^3'
composer update
mkdir -p build/baseline
git archive 1.0.2 src resources stubs | tar -x -C build/baseline
for run in 1 2 3; do
    php -d opcache.enable_cli=1 -d opcache.file_update_protection=0 \
        -d auto_prepend_file=benchmarks/baseline.php \
        vendor/bin/pest --no-coverage benchmarks/BoardBenchmark.php
    php -d opcache.enable_cli=1 -d opcache.file_update_protection=0 \
        vendor/bin/pest --no-coverage benchmarks/BoardBenchmark.php
done
```

The baseline loader prepends only the old package source to the existing Composer loader. The test application, dependencies and fixture stay constant. The package service provider loads the views from the corresponding source tree. Use the second PHP command alone to time the current checkout on Filament 5.
