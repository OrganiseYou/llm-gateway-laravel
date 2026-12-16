<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Console;

use Illuminate\Console\Command;
use OrganiseYou\LlmGateway\Contract\CheckResult;
use OrganiseYou\LlmGateway\Contract\CheckStatus;
use OrganiseYou\LlmGateway\Contract\Credentials\BearerKey;
use OrganiseYou\LlmGateway\Contract\Credentials\BearerToken;
use OrganiseYou\LlmGateway\Contract\Credentials\CredentialKind;
use OrganiseYou\LlmGateway\Contract\Credentials\Credentials;
use OrganiseYou\LlmGateway\Contract\Credentials\HeaderKey;
use OrganiseYou\LlmGateway\Contract\Credentials\NoCredentials;
use OrganiseYou\LlmGateway\Contract\Credentials\TokenSupplier;
use OrganiseYou\LlmGateway\Contract\GatewayException;
use OrganiseYou\LlmGateway\Contract\Secret;
use OrganiseYou\LlmGateway\Preset\Preset;
use OrganiseYou\LlmGatewayLaravel\BridgeConfig;
use OrganiseYou\LlmGatewayLaravel\Catalogue\Catalogue;
use OrganiseYou\LlmGatewayLaravel\Catalogue\UnknownEntry;
use OrganiseYou\LlmGatewayLaravel\LlmGateways;
use OrganiseYou\LlmGatewayLaravel\Transport\MissingOutboundRule;
use SensitiveParameter;
use Throwable;

/**
 * The library's connection check for one entry, one model and one key, from the command line. It sends only the
 * library's fixed test texts, through the same transport, outbound rule and events as every gateway. The key is
 * asked without echo, or taken from --key; it is never printed.
 */
final class CheckConnectionCommand extends Command
{
    /** @var string */
    protected $signature = 'llm-gateway:check
        {entry : The id of a catalogue entry that is switched on}
        {model : The model name, as the provider names it}
        {--base-url= : The address, for an entry that asks for one or allows one}
        {--setting=* : A setting of the entry, as key=value; repeat for more}
        {--header-key : Send the key in the header the entry names, not as a bearer}
        {--no-key : Sign in with nothing, for a server without a key}
        {--key= : The key or token. Better: leave it out and type it at the prompt, so it stays out of the shell history}
        {--timeout= : Seconds for each request of the check; the config value timeouts.call when left out}';

    /** @var string */
    protected $description = 'Check a connection to a provider: sign-in, model, tool call, structured answer and stream.';

    private const array POINTS = [
        'signIn' => 'Sign-in',
        'modelExists' => 'Model exists',
        'toolCall' => 'Tool call',
        'structuredAnswer' => 'Structured answer',
        'stream' => 'Stream',
    ];

    public function handle(LlmGateways $gateways, Catalogue $catalogue, BridgeConfig $config): int
    {
        $entryId = $this->argument('entry');
        $model = $this->argument('model');
        if (! is_string($entryId) || ! is_string($model)) {
            return self::INVALID;
        }

        try {
            $preset = $catalogue->preset($entryId);
        } catch (UnknownEntry $unknown) {
            $this->error($unknown->getMessage());

            return self::INVALID;
        }

        $settings = $this->settings();
        if ($settings === null) {
            $this->error('A setting is written as key=value.');

            return self::INVALID;
        }

        $timeout = $this->option('timeout');
        if ($timeout !== null && (! is_numeric($timeout) || (float) $timeout <= 0.0)) {
            $this->error('The timeout is a number of seconds above 0.');

            return self::INVALID;
        }

        try {
            $credentials = $this->credentials($preset);
        } catch (Throwable) {
            // The text of what a credential class threw may hold the key: none of it is printed.
            $this->error('This key cannot be used: it is empty, or holds a control character or a space at its start or end.');

            return self::INVALID;
        }
        if ($credentials === null) {
            $this->error('The entry ' . $preset->id . ' does not accept this way of signing in.');

            return self::INVALID;
        }

        $baseUrl = $this->option('base-url');

        try {
            $gateway = $gateways->make($preset->id, $credentials, is_string($baseUrl) && $baseUrl !== '' ? $baseUrl : null, $settings);
            $report = $gateway->check($model, $timeout === null ? $config->callTimeoutSeconds : (float) $timeout);
        } catch (GatewayException $refused) {
            $this->error('Not checked: ' . $refused->reason->value . ($refused->detail === null ? '' : ' (' . $refused->detail . ')') . '.');

            return self::FAILURE;
        } catch (MissingOutboundRule $missing) {
            $this->error($missing->getMessage());

            return self::FAILURE;
        }

        $rows = [];
        foreach (self::POINTS as $property => $label) {
            /** @var CheckResult $result */
            $result = $report->{$property};
            $rows[] = [$label, self::status($result->status), $result->reason->value ?? '', $result->providerCode ?? '', $result->httpStatus ?? ''];
        }
        $this->table(['Point', 'Answer', 'Reason', 'Provider code', 'HTTP status'], $rows);
        $this->line('Trace id: ' . $report->traceId);

        return $report->allPassed() ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return array<string, string>|null null when a setting is not written as key=value
     */
    private function settings(): ?array
    {
        $settings = [];
        $given = $this->option('setting');
        foreach (is_array($given) ? $given : [] as $pair) {
            if (! is_string($pair) || ! str_contains($pair, '=')) {
                return null;
            }
            [$key, $value] = explode('=', $pair, 2);
            $settings[$key] = $value;
        }

        return $settings;
    }

    /**
     * The credentials of the kind the entry accepts, with the key from --key or the prompt; null when the entry
     * accepts no kind that fits the options.
     */
    private function credentials(Preset $preset): ?Credentials
    {
        $accepts = static fn(CredentialKind $kind): bool => in_array($kind, $preset->credentialKinds, true);

        if ((bool) $this->option('no-key')) {
            return $accepts(CredentialKind::None) ? new NoCredentials() : null;
        }

        $key = $this->option('key');
        if (! is_string($key) || $key === '') {
            $key = (string) $this->secret('The key or token' . ($accepts(CredentialKind::None) ? ' (empty for none)' : ''));
        }
        if ($key === '' && $accepts(CredentialKind::None)) {
            return new NoCredentials();
        }

        return match (true) {
            (bool) $this->option('header-key') => $accepts(CredentialKind::HeaderKey) ? new HeaderKey($key) : null,
            $accepts(CredentialKind::BearerKey) => new BearerKey($key),
            $accepts(CredentialKind::HeaderKey) => new HeaderKey($key),
            $accepts(CredentialKind::BearerToken) => new BearerToken(self::fixedToken($key)),
            default => null,
        };
    }

    /**
     * A token typed for this one check, for an entry that signs in with a short-lived token.
     */
    private static function fixedToken(#[SensitiveParameter] string $token): TokenSupplier
    {
        $secret = new Secret($token);

        return new readonly class ($secret) implements TokenSupplier {
            public function __construct(private Secret $secret) {}

            public function token(): Secret
            {
                return $this->secret;
            }
        };
    }

    private static function status(CheckStatus $status): string
    {
        return match ($status) {
            CheckStatus::Yes => 'yes',
            CheckStatus::No => 'no',
            CheckStatus::NotSupported => 'not supported',
            CheckStatus::NotRun => 'not run',
        };
    }
}
