<?php

use GuzzleHttp\Psr7\HttpFactory;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

return [
    /*
     * Bind PSR interfaces to Guzzle's implementations
     *
     * monolog-ntfy.client is a Guzzle client with a 2 second connect timeout and a 5 second total
     * timeout. If you replace it, set timeouts on your own client.
     */
    'bindings' => [
        ClientInterface::class => 'monolog-ntfy.client',
        RequestFactoryInterface::class => HttpFactory::class,
        StreamFactoryInterface::class => HttpFactory::class,
    ],
];
