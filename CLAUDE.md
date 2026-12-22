# monolog-ntfy

A Monolog handler that sends log messages to an [ntfy](https://ntfy.sh) topic via a PSR-18 HTTP client, integrated into Laravel's logging system as a `monolog` channel driver.

## Public API

No facades. Consumers wire this directly into `config/logging.php`:

```php
'ntfy' => [
    'driver'  => 'monolog',
    'handler' => \audunru\MonologNtfy\Handlers\NtfyHandler::class,
    'with'    => [
        'url' => env('NTFY_URL'),
        'token' => env('NTFY_TOKEN'),
        'title' => env('APP_NAME'),
    ],
    'level'   => 'warning',
],
```

Then call `Log::channel('ntfy')->error('...')`.

The concrete handler is `src/Handlers/NtfyHandler.php`. The PSR-18/PSR-17 interfaces (`ClientInterface`, `RequestFactoryInterface`, `StreamFactoryInterface`) are injected via the constructor. `token` and `title` are optional.

## Service Provider

`MonologNtfyProvider` publishes config and reads `monolog-ntfy.bindings` to wire PSR interface → implementation bindings contextually for `NtfyHandler`. Config key: `monolog-ntfy`. Publish tag: `monolog-ntfy-config`.

It also binds `monolog-ntfy.client`, the default `ClientInterface`: a Guzzle client with timeouts.

The bindings are read in `packageRegistered()`, which spatie/laravel-package-tools calls **after** it merges the package config. So the package defaults apply also when the app did not publish `config/monolog-ntfy.php`. Do not move the loop to `registeringPackage()`: that hook runs before the merge, and the bindings are empty there.

## Dependencies

- Internal: none
- External: defaults to `guzzlehttp/guzzle` + `guzzlehttp/psr7` (not in `require`, they come with `laravel/framework`); any PSR-18/PSR-17 compatible client can be substituted by changing `config/monolog-ntfy.php`

## Testing

```bash
composer test
```

Tests log through `Log::channel('ntfy')` with a Guzzle `MockHandler` behind `monolog-ntfy.client`. No real HTTP calls are made. See `tests/Unit/NtfyHandlerTest.php`. `tests/Unit/MonologNtfyProviderTest.php` checks the merged default config and the timeouts.

## Conventions / Gotchas

- `write()` must not throw. A `stack` channel does not ignore exceptions by default, so an ntfy outage would crash each request that logs a message. Failures go to `error_log()`.
- PSR-18 clients do not throw for 4xx and 5xx, so the handler checks the status code itself.
- PSR-18 has no timeout per request, so the timeouts are on the client.
- Do not send through Laravel's `Http` facade: apps can log its failed calls, and that log message would come back to this handler.
