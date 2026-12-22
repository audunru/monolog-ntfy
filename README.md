# ntfy handler for Monolog

[![Build Status](https://github.com/audunru/monolog-ntfy/actions/workflows/validate.yml/badge.svg)](https://github.com/audunru/monolog-ntfy/actions/workflows/validate.yml)
[![Coverage Status](https://coveralls.io/repos/github/audunru/monolog-ntfy/badge.svg?branch=main)](https://coveralls.io/github/audunru/monolog-ntfy?branch=main)

Monolog (a PHP logging library) uses _handlers_ to send log messages to various destinations. This is one such handler, for sending Monolog log messages to a topic on [ntfy](https://ntfy.sh), either on ntfy.sh or on your own server.

This package uses [Guzzle](https://docs.guzzlephp.org/) by default, but you can replace that with another PSR compatible HTTP client if you wish.

# Installation

```bash
composer require audunru/monolog-ntfy
```

## Edit configuration

Add ntfy to the channels section of `config/logging.php`:

```php
'channels' => [
    'ntfy' => [
        'driver'  => 'monolog',
        'handler' => \audunru\MonologNtfy\Handlers\NtfyHandler::class,
        'with'    => [
            'url' => env('NTFY_URL'), // Server and topic, e.g. https://ntfy.sh/my-topic
            'token' => env('NTFY_TOKEN'), // Optional
            'title' => env('APP_NAME'), // Optional
        ],
        'level'   => 'warning',
    ],
],
```

Log something to ntfy:

```php
Log::channel("ntfy")->error("Test");
```

The notification title is the configured title and the log level, e.g. `My app: ERROR`. The log level also sets the priority:

| Log level          | ntfy priority |
| ------------------ | ------------- |
| Critical and above | `urgent`      |
| Error              | `high`        |
| Below error        | `default`     |

Only the log message is sent, not the context. Messages longer than 4096 bytes are cut, because ntfy sends them as attachments.

## Failed requests

If ntfy is down or rejects the token, the handler does not throw. It writes the failure to the PHP error log.

## Publish configuration

You only need this to use another HTTP client. Publish the configuration file by running:

```bash
php artisan vendor:publish --tag=monolog-ntfy-config
```

The default client has a 2 second connect timeout and a 5 second total timeout. PSR-18 has no timeouts, so set them on your own client. The client must not log its own failures to the ntfy channel, because that creates a loop.
