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

use PapiAI\Core\Exception\TimeoutException;
use PapiAI\Core\Http\Timeouts;
use PapiAI\ElevenLabs\ElevenLabsProvider;
use PapiAI\ElevenLabs\Tests\Fixtures\UnresponsiveServer;

class ElevenLabsProviderElsewhere extends ElevenLabsProvider
{
    public string $address = '';

    protected function request(string $url, array $payload): string
    {
        return parent::request($this->address, $payload);
    }
}

describe('ElevenLabsProvider timeouts', function () {
    it('gives up on a server that never answers', function () {
        $server = new UnresponsiveServer('silent');
        $provider = new ElevenLabsProviderElsewhere('test-key', timeouts: new Timeouts(connect: 1, total: 1));
        $provider->address = $server->url;

        expect(fn () => $provider->synthesize('Hello'))
            ->toThrow(TimeoutException::class, 'The request to provider "elevenlabs" timed out');
    });

    it('gives up on an answer that stalls midway', function () {
        $server = new UnresponsiveServer('stalls');
        $provider = new ElevenLabsProviderElsewhere('test-key', timeouts: new Timeouts(connect: 1, total: 1));
        $provider->address = $server->url;

        expect(fn () => $provider->synthesize('Hello'))->toThrow(TimeoutException::class);
    });
});
