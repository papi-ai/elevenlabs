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

namespace PapiAI\ElevenLabs;

use PapiAI\Core\AudioResponse;
use PapiAI\Core\Contracts\TextToSpeechProviderInterface;
use PapiAI\Core\Contracts\TransportInterface;
use PapiAI\Core\Exception\AuthenticationException;
use PapiAI\Core\Exception\ProviderException;
use PapiAI\Core\Exception\RateLimitException;
use PapiAI\Core\Http\CurlTransport;
use PapiAI\Core\Http\HttpRequest;
use PapiAI\Core\Http\ProviderTransport;
use PapiAI\Core\Http\Timeouts;
use RuntimeException;

/**
 * ElevenLabs API provider for PapiAI.
 *
 * Bridges PapiAI's core types (AudioResponse) with the ElevenLabs Text-to-Speech API,
 * handling format conversion. Supports text-to-speech synthesis with multiple voices
 * and configurable audio output formats. Authentication via xi-api-key header.
 * All HTTP via ext-curl.
 *
 * @see https://elevenlabs.io/docs/api-reference
 */
class ElevenLabsProvider implements TextToSpeechProviderInterface
{
    private const API_BASE = 'https://api.elevenlabs.io/v1';

    private const VOICES = [
        'Rachel' => '21m00Tcm4TlvDq8ikWAM',
        'Domi' => 'AZnzlk1XvdvUeBnXmlld',
        'Bella' => 'EXAVITQu4vr4xnSDxMaL',
        'Antoni' => 'ErXwobaYiN019PkySvjV',
        'Elli' => 'MF3mGyEYCl7XYWbV9V6O',
        'Josh' => 'TxGEqnHWrfWFTfGW9XjX',
        'Arnold' => 'VR6AewLTigWG4xSOukaG',
        'Adam' => 'pNInz6obpgDQGcFmaJgB',
        'Sam' => 'yoZ06aMxZJJ28mfd3POQ',
    ];

    private readonly ProviderTransport $http;

    /**
     * @param string $apiKey       ElevenLabs API key for authentication
     * @param string $defaultVoice Default voice name or ID (defaults to 'Rachel')
     * @param string $defaultModel Default TTS model (defaults to 'eleven_multilingual_v2')
     * @param Timeouts $timeouts How long to wait on the network
     * @param TransportInterface|null $transport What carries the requests; a CurlTransport with those timeouts unless given
     */
    public function __construct(
        private readonly string $apiKey,
        private readonly string $defaultVoice = 'Rachel',
        private readonly string $defaultModel = 'eleven_multilingual_v2',
        private readonly Timeouts $timeouts = new Timeouts(),
        ?TransportInterface $transport = null,
    ) {
        $this->http = new ProviderTransport($this->getName(), $transport ?? new CurlTransport($timeouts));
    }

    /**
     * Synthesize text into audio using the ElevenLabs TTS API.
     *
     * @param string               $text    The text to convert to speech
     * @param array<string, mixed> $options Optional settings: 'voice', 'model', 'format'
     *
     * @return AudioResponse The generated audio data with format and model metadata
     *
     * @throws RuntimeException        If the API request fails
     * @throws AuthenticationException If the API key is invalid
     * @throws RateLimitException      If the rate limit is exceeded
     * @throws ProviderException       If the API returns an error
     */
    public function synthesize(string $text, array $options = []): AudioResponse
    {
        $voice = $options['voice'] ?? $this->defaultVoice;
        $voiceId = self::VOICES[$voice] ?? $voice;
        $model = $options['model'] ?? $this->defaultModel;
        $format = $options['format'] ?? 'mp3_44100_128';

        $payload = [
            'text' => $text,
            'model_id' => $model,
        ];

        $url = self::API_BASE . '/text-to-speech/' . $voiceId . '?output_format=' . $format;

        $data = $this->request($url, $payload);

        return new AudioResponse(
            data: $data,
            format: $this->extractBaseFormat($format),
            model: $model,
        );
    }

    /**
     * Return the provider identifier for error reporting.
     */
    private function getName(): string
    {
        return 'elevenlabs';
    }

    /**
     * Extract the base audio format from the output_format parameter.
     */
    private function extractBaseFormat(string $outputFormat): string
    {
        $parts = explode('_', $outputFormat);

        return $parts[0];
    }

    /**
     * Make a POST request to the ElevenLabs API.
     *
     * @param string               $url     The full API endpoint URL
     * @param array<string, mixed> $payload The JSON request body
     *
     * @return string The raw response body
     *
     * @throws RuntimeException        When the request gets no answer
     * @throws AuthenticationException If the API key is invalid (HTTP 401)
     * @throws RateLimitException      If the rate limit is exceeded (HTTP 429)
     * @throws ProviderException       If the API returns any other error
     */
    protected function request(string $url, array $payload): string
    {
        $answer = $this->http->send(new HttpRequest(
            'POST',
            $url,
            ['Content-Type: application/json', 'xi-api-key: ' . $this->apiKey],
            (string) json_encode($payload),
        ));
        $response = $answer->body;
        $httpCode = $answer->status;

        if ($httpCode >= 400) {
            $data = json_decode($response, true);
            $this->throwForStatusCode($httpCode, is_array($data) ? $data : null);
        }

        return $response;
    }

    /**
     * Throw the appropriate exception based on HTTP status code.
     *
     * @throws AuthenticationException
     * @throws RateLimitException
     * @throws ProviderException
     */
    private function throwForStatusCode(int $httpCode, ?array $data): never
    {
        $errorMessage = is_array($data) ? ($data['detail']['message'] ?? $data['detail'] ?? 'Unknown error') : 'Unknown error';

        if ($httpCode === 401) {
            throw new AuthenticationException(
                $this->getName(),
                $httpCode,
                $data,
            );
        }

        if ($httpCode === 429) {
            throw new RateLimitException(
                $this->getName(),
                statusCode: $httpCode,
                responseBody: $data,
            );
        }

        throw new ProviderException(
            "ElevenLabs API error ({$httpCode}): {$errorMessage}",
            $this->getName(),
            $httpCode,
            $data,
        );
    }
}
