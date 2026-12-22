<?php

namespace audunru\MonologNtfy\Handlers;

use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * A failed post must not throw: the app would crash on each request that logs a message while the
 * ntfy server is down or rejects the token. The failure goes to the PHP error log instead.
 */
class NtfyHandler extends AbstractProcessingHandler
{
    /**
     * ntfy sends a longer message as an attachment.
     */
    private const int MAX_BYTES = 4096;

    public function __construct(
        private ClientInterface $httpClient,
        private RequestFactoryInterface $requestFactory,
        private StreamFactoryInterface $streamFactory,
        private ?string $url,
        private ?string $token = null,
        private ?string $title = null,
        int|string|Level $level = Level::Debug,
    ) {
        parent::__construct($level);
    }

    protected function write(LogRecord $record): void
    {
        try {
            // A PSR-18 client does not throw for an error status
            $status = $this->httpClient->sendRequest($this->createRequest($record))->getStatusCode();

            if ($status >= 300) {
                error_log('ntfy: HTTP '.$status);
            }
        } catch (ClientExceptionInterface $e) {
            error_log('ntfy: '.$e->getMessage());
        }
    }

    private function createRequest(LogRecord $record): RequestInterface
    {
        $level = $record->level->getName();
        $request = $this->requestFactory->createRequest('POST', (string) $this->url)
            ->withHeader('Title', $this->title === null ? $level : $this->title.': '.$level)
            ->withHeader('Priority', match (true) {
                $record->level->isHigherThan(Level::Error) => 'urgent',
                $record->level === Level::Error => 'high',
                default => 'default',
            })
            ->withBody($this->streamFactory->createStream(mb_strcut($record->message, 0, self::MAX_BYTES, 'UTF-8')));

        return $this->token === null ? $request : $request->withHeader('Authorization', 'Bearer '.$this->token);
    }
}
