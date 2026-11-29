<?php

/*
 * This file is part of PapiAI,
 * A simple but powerful PHP library for building AI agents.
 *
 * (c) Marcello Duarte <marcello.duarte@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

use PapiAI\Core\Contracts\TransportInterface;
use PapiAI\Core\Exception\ProviderException;
use PapiAI\Core\Exception\TimeoutException;
use PapiAI\Core\Exception\TransportException;
use PapiAI\Core\Http\HttpRequest;
use PapiAI\Core\Http\HttpResponse;
use PapiAI\Core\Http\HttpStream;
use PapiAI\ElevenLabs\ElevenLabsProvider;

class ElevenLabsRecordingTransport implements TransportInterface
{
    /** @var list<HttpRequest> */
    public array $sent = [];

    /** @var list<HttpRequest> */
    public array $streamed = [];

    public function __construct(private readonly HttpResponse|HttpStream|TransportException $outcome)
    {
    }

    public function send(HttpRequest $request): HttpResponse
    {
        $this->sent[] = $request;

        return $this->outcome instanceof HttpResponse ? $this->outcome : throw $this->outcome;
    }

    public function stream(HttpRequest $request): HttpStream
    {
        $this->streamed[] = $request;

        return $this->outcome instanceof HttpStream ? $this->outcome : throw $this->outcome;
    }
}

describe('ElevenLabsProvider transport', function () {
    it('sends its requests through the transport it is given', function () {
        $transport = new ElevenLabsRecordingTransport(new HttpResponse(500, '{"error":{"message":"The service is down"}}'));
        $provider = new ElevenLabsProvider('test-key', transport: $transport);

        expect(fn () => $provider->synthesize('Hello'))->toThrow(ProviderException::class);
        expect($transport->sent)->toHaveCount(1);
        expect($transport->sent[0]->method)->toBe('POST');
        expect(json_decode((string) $transport->sent[0]->body, true))->toBeArray();
        expect($transport->streamed)->toBe([]);
    });

    it('tells a request that got no answer as its own failure', function () {
        $transport = new ElevenLabsRecordingTransport(new TransportException('Could not resolve host: api.example.test'));
        $provider = new ElevenLabsProvider('test-key', transport: $transport);

        expect(fn () => $provider->synthesize('Hello'))->toThrow(
            ProviderException::class,
            'The request to provider "elevenlabs" failed: Could not resolve host: api.example.test.',
        );
    });

    it('tells a timeout of the transport as its own timeout', function () {
        $transport = new ElevenLabsRecordingTransport(new TransportException('Operation timed out', timedOut: true));
        $provider = new ElevenLabsProvider('test-key', transport: $transport);

        expect(fn () => $provider->synthesize('Hello'))->toThrow(TimeoutException::class, 'The request to provider "elevenlabs" timed out');
    });
});
