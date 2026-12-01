<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Api;

use Psr\Log\LoggerInterface;
use Yu\NovaPoshta\Exception\NotConfiguredException;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshtaApi\Client;
use Yu\NovaPoshtaApi\NovaPoshta;
use Yu\NovaPoshtaApi\Transport\CurlTransport;

/**
 * API clients of one timeout/retry profile, one per API key.
 */
class NovaPoshtaProvider
{
    /**
     * @var array<string, NovaPoshta>
     */
    private array $instances = [];

    /**
     * @param list<int|float|string> $retryDelays seconds before each retry of a read call
     */
    public function __construct(
        private readonly Config $config,
        private readonly LoggerInterface $logger,
        private readonly float $timeout = 10.0,
        private readonly float $connectTimeout = 5.0,
        private readonly array $retryDelays = Client::DEFAULT_RETRY_DELAYS,
    ) {
    }

    /**
     * API client with the API key of the store.
     *
     * @param int|null $storeId
     * @return NovaPoshta
     * @throws NotConfiguredException
     */
    public function forStore(?int $storeId = null): NovaPoshta
    {
        $apiKey = $this->config->getApiKey($storeId);
        if ($apiKey === null) {
            throw new NotConfiguredException(__('Nova Poshta API key is not configured.'));
        }

        return $this->forApiKey($apiKey);
    }

    /**
     * API client for the given key; one instance per key per request.
     *
     * @param string $apiKey
     * @return NovaPoshta
     */
    public function forApiKey(#[\SensitiveParameter] string $apiKey): NovaPoshta
    {
        // keyed by hash so the key itself is not kept as an array key
        $id = hash('sha256', $apiKey);

        return $this->instances[$id] ??= NovaPoshta::create(
            $apiKey,
            new CurlTransport($this->timeout, $this->connectTimeout),
            $this->logger,
            array_map(static fn (int|float|string $delay): float => (float)$delay, $this->retryDelays),
        );
    }
}
