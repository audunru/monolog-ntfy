<?php

namespace audunru\MonologNtfy\Tests\Unit;

use audunru\MonologNtfy\Handlers\NtfyHandler;
use audunru\MonologNtfy\Tests\TestCase;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;

class NtfyHandlerTest extends TestCase
{
    private MockHandler $server;

    protected function setUp(): void
    {
        parent::setUp();

        $this->server = new MockHandler([new Response(200)]);
        $this->app->bind(
            'monolog-ntfy.client',
            fn () => new Client(['handler' => HandlerStack::create($this->server)])
        );

        config(['logging.channels.ntfy' => [
            'driver' => 'monolog',
            'handler' => NtfyHandler::class,
            'with' => [
                'url' => 'https://ntfy.example.test/topic',
                'token' => 'tk_test',
                'title' => 'My app',
            ],
            'level' => 'warning',
        ]]);
    }

    public static function priorities(): array
    {
        return [
            'warning' => ['warning', 'default'],
            'error' => ['error', 'high'],
            'critical' => ['critical', 'urgent'],
            'emergency' => ['emergency', 'urgent'],
        ];
    }

    #[DataProvider('priorities')]
    public function test_it_posts_the_message_with_a_priority_for_the_level(string $level, string $priority)
    {
        Log::channel('ntfy')->log($level, 'Something went wrong');

        $request = $this->server->getLastRequest();
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('https://ntfy.example.test/topic', (string) $request->getUri());
        $this->assertSame('Bearer tk_test', $request->getHeaderLine('Authorization'));
        $this->assertSame('My app: '.strtoupper($level), $request->getHeaderLine('Title'));
        $this->assertSame($priority, $request->getHeaderLine('Priority'));
        $this->assertSame('Something went wrong', (string) $request->getBody());
    }

    public function test_it_does_not_send_below_the_channel_level()
    {
        Log::channel('ntfy')->info('Just so you know');

        $this->assertNull($this->server->getLastRequest());
    }

    public function test_it_cuts_a_long_message_to_the_ntfy_limit()
    {
        // The leading "a" puts the 4096-byte limit in the middle of a two-byte character
        Log::channel('ntfy')->warning('a'.str_repeat('æ', 2500));

        $body = (string) $this->server->getLastRequest()->getBody();
        $this->assertSame(4095, strlen($body));
        $this->assertTrue(mb_check_encoding($body, 'UTF-8'));
    }

    public function test_the_title_is_only_the_level_without_a_configured_title()
    {
        config(['logging.channels.ntfy.with.title' => null]);

        Log::channel('ntfy')->error('Something went wrong');

        $this->assertSame('ERROR', $this->server->getLastRequest()->getHeaderLine('Title'));
    }

    public function test_it_sends_no_authorization_header_without_a_token()
    {
        config(['logging.channels.ntfy.with.token' => null]);

        Log::channel('ntfy')->error('Something went wrong');

        $this->assertFalse($this->server->getLastRequest()->hasHeader('Authorization'));
    }

    public function test_a_failed_post_does_not_throw_from_the_log_call()
    {
        $this->server = new MockHandler([
            new Response(401),
            new ConnectException('Connection refused', new Request('POST', 'https://ntfy.example.test/topic')),
        ]);
        $errorLog = tempnam(sys_get_temp_dir(), 'ntfy');
        $previous = ini_set('error_log', $errorLog);

        try {
            Log::channel('ntfy')->warning('Token rejected');
            Log::channel('ntfy')->error('Server down');
        } finally {
            ini_set('error_log', (string) $previous);
        }

        $written = (string) file_get_contents($errorLog);
        unlink($errorLog);
        $this->assertStringContainsString('ntfy: HTTP 401', $written);
        $this->assertStringContainsString('ntfy: Connection refused', $written);
    }
}
