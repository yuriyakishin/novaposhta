<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Sender;

use Psr\Log\LoggerInterface;
use Yu\NovaPoshta\Model\Api\NovaPoshtaProvider;
use Yu\NovaPoshta\Model\Cache\Type as CacheType;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshtaApi\Enum\MarkingType;
use Yu\NovaPoshtaApi\Exception\NovaPoshtaException;
use Yu\NovaPoshtaApi\NovaPoshta;

/**
 * Sender data from the Nova Poshta account for the settings page, cached for an hour.
 */
class SenderDirectory
{
    private const CACHE_PREFIX = 'yu_np_sender_';
    private const CACHE_LIFETIME = 3600;

    public function __construct(
        private readonly NovaPoshtaProvider $novaPoshtaProvider,
        private readonly Config $config,
        private readonly CacheType $cache,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Sender counterparties of the Nova Poshta account.
     *
     * @return list<array{ref: string, name: string}>
     */
    public function getCounterparties(): array
    {
        return $this->remember('counterparties', static function (NovaPoshta $np): array {
            $rows = [];
            foreach ($np->counterparty()->getCounterparties()->items as $counterparty) {
                $rows[] = [
                    'ref' => (string)$counterparty->Ref,
                    'name' => (string)($counterparty->CounterpartyFullName ?? $counterparty->Description),
                ];
            }

            return $rows;
        });
    }

    /**
     * Contact persons of the sender counterparty.
     *
     * @param string $counterpartyRef
     * @return list<array{ref: string, name: string, phone: string}>
     */
    public function getContacts(string $counterpartyRef): array
    {
        return $this->remember('contacts_' . $counterpartyRef, static function (NovaPoshta $np) use (
            $counterpartyRef
        ): array {
            $rows = [];
            foreach ($np->counterparty()->getCounterpartyContactPersons($counterpartyRef)->items as $contact) {
                $rows[] = [
                    'ref' => (string)$contact->Ref,
                    'name' => (string)$contact->Description,
                    'phone' => (string)$contact->Phones,
                ];
            }

            return $rows;
        });
    }

    /**
     * Addresses of the sender counterparty.
     *
     * @param string $counterpartyRef
     * @return list<array{ref: string, name: string}>
     */
    public function getAddresses(string $counterpartyRef): array
    {
        return $this->remember('addresses_' . $counterpartyRef, static function (NovaPoshta $np) use (
            $counterpartyRef
        ): array {
            $rows = [];
            foreach ($np->counterparty()->getCounterpartyAddresses($counterpartyRef) as $address) {
                $rows[] = [
                    'ref' => (string)$address->Ref,
                    'name' => trim((string)$address->CityDescription . ', ' . (string)$address->Description, ', '),
                ];
            }

            return $rows;
        });
    }

    /**
     * Marking formats the sender may print.
     *
     * @param string $counterpartyRef
     * @return list<MarkingType>
     */
    public function getAllowedMarkingTypes(string $counterpartyRef): array
    {
        $values = $this->remember('marking_' . $counterpartyRef, static function (NovaPoshta $np) use (
            $counterpartyRef
        ): array {
            return array_map(
                static fn (MarkingType $type): string => $type->value,
                $np->counterparty()->getCounterpartyOptions($counterpartyRef)->getAllowedMarkingTypes()
            );
        });

        return array_values(array_filter(array_map(
            static fn (mixed $value): ?MarkingType => is_string($value) ? MarkingType::tryFrom($value) : null,
            $values
        )));
    }

    /**
     * Payment control (AfterpaymentOnGoodsCost) instead of classic cash on delivery; business contracts only.
     *
     * @param string $counterpartyRef
     * @return bool
     */
    public function canUsePaymentControl(string $counterpartyRef): bool
    {
        $values = $this->remember('payment_control_' . $counterpartyRef, static function (NovaPoshta $np) use (
            $counterpartyRef
        ): array {
            $options = $np->counterparty()->getCounterpartyOptions($counterpartyRef);

            return [(bool)$options->CanAfterpaymentOnGoodsCost];
        });

        return ($values[0] ?? false) === true;
    }

    /**
     * Cached API answer; a failed call returns [] and is not cached.
     *
     * @param string $key
     * @param callable(NovaPoshta): array $load
     * @return array<mixed>
     */
    private function remember(string $key, callable $load): array
    {
        $apiKey = $this->config->getImportApiKey();
        if ($apiKey === null) {
            return [];
        }
        // the key is part of the cache id: another account must not see these lists
        $cacheId = self::CACHE_PREFIX . hash('sha256', $apiKey . '|' . $key);
        $cached = $this->cache->load($cacheId);
        if ($cached !== false) {
            return (array)json_decode((string)$cached, true);
        }
        try {
            $rows = $load($this->novaPoshtaProvider->forApiKey($apiKey));
        } catch (NovaPoshtaException $e) {
            $this->logger->warning('Nova Poshta sender lists failed: ' . $e->getMessage());

            return [];
        }
        $this->cache->save(
            json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $cacheId,
            [CacheType::CACHE_TAG],
            self::CACHE_LIFETIME
        );

        return $rows;
    }
}
