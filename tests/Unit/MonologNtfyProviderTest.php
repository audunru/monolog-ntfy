<?php

namespace audunru\MonologNtfy\Tests\Unit;

use audunru\MonologNtfy\Handlers\NtfyHandler;
use audunru\MonologNtfy\Tests\TestCase;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;

class MonologNtfyProviderTest extends TestCase
{
    public function test_default_bindings_are_merged()
    {
        $this->assertEquals(
            [
                'bindings' => [
                    'Psr\Http\Client\ClientInterface' => 'monolog-ntfy.client',
                    'Psr\Http\Message\RequestFactoryInterface' => 'GuzzleHttp\Psr7\HttpFactory',
                    'Psr\Http\Message\StreamFactoryInterface' => 'GuzzleHttp\Psr7\HttpFactory',
                ],
            ],
            config('monolog-ntfy')
        );
    }

    public function test_ntfy_handler_resolves_from_container_with_default_bindings()
    {
        $handler = $this->app->make(NtfyHandler::class, ['url' => 'https://ntfy.example.test/topic']);

        $this->assertInstanceOf(NtfyHandler::class, $handler);
    }

    public function test_default_client_has_timeouts()
    {
        $mock = new MockHandler([new Response(200)]);

        $this->app->make('monolog-ntfy.client')
            ->send(new Request('POST', 'https://ntfy.example.test/topic'), ['handler' => $mock]);

        $this->assertSame(2, $mock->getLastOptions()['connect_timeout']);
        $this->assertSame(5, $mock->getLastOptions()['timeout']);
    }
}
