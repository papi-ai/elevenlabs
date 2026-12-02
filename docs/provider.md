# ElevenLabs

ElevenLabs text-to-speech provider for PapiAI. This is a voice synthesis service, not an LLM provider. It implements `TextToSpeechProviderInterface` only.

## Installation

```bash
composer require papi-ai/elevenlabs
```

## Usage

```php
use PapiAI\ElevenLabs\ElevenLabsProvider;

$provider = new ElevenLabsProvider(
    apiKey: $_ENV['ELEVENLABS_API_KEY'],
);

$audio = $provider->synthesize('Hello world!');
$audio->save('output.mp3');
```

## Voices

Built-in voices with name-to-ID mapping:

- Rachel (default)
- Domi
- Bella
- Antoni
- Elli
- Josh
- Arnold
- Adam
- Sam

Custom voice IDs can be passed via options:

```php
$audio = $provider->synthesize('Hello!', [
    'voice' => 'Josh',
    'model' => 'eleven_multilingual_v2',
]);
```

## Capabilities

| Capability | Supported |
|---|---|
| Text-to-speech | Yes |

ElevenLabs is a dedicated text-to-speech service. It does not support chat, tool calling, or any LLM capabilities. Use it alongside an LLM provider to add voice output to your agents.

## Timeouts

A call is given up on after 10 seconds without a connection, or 600 seconds in all, and the
provider then throws `PapiAI\Core\Exception\TimeoutException`, a `ProviderException`.

```php
use PapiAI\Core\Http\Timeouts;
use PapiAI\ElevenLabs\ElevenLabsProvider;

$provider = new ElevenLabsProvider(
    apiKey: $apiKey,
    timeouts: new Timeouts(connect: 5, total: 120, idle: 60),
);
```

The requests themselves go through core's `TransportInterface`. Pass `transport:` to the constructor
to stand in for the network in a test; see
[The Transport](https://github.com/papi-ai/papi-core#the-transport) in papi-core.

## Requirements

- PHP 8.2+
- `ext-curl`
- `papi-ai/papi-core`, which Composer installs alongside
