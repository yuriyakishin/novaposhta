<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Carrier;

use Magento\Framework\Exception\LocalizedException;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshtaApi\Enum\ServiceType;

/**
 * Full service type: the sender side from the settings, the recipient side from the method.
 */
class ServiceTypeResolver
{
    public function __construct(
        private readonly Config $config,
    ) {
    }

    /**
     * Service type of the method: the sender side from the settings, the recipient side from the method.
     *
     * @param DeliveryMethod $method
     * @param int|null $storeId
     * @return ServiceType
     * @throws LocalizedException
     */
    public function resolve(DeliveryMethod $method, ?int $storeId = null): ServiceType
    {
        $sender = $this->config->getSenderType($storeId) === Config::SENDER_TYPE_DOORS ? 'Doors' : 'Warehouse';
        $recipient = match ($method) {
            DeliveryMethod::Warehouse => 'Warehouse',
            DeliveryMethod::Postomat => 'Postomat',
            DeliveryMethod::Door => 'Doors',
        };

        return ServiceType::tryFrom($sender . $recipient)
            ?? throw new LocalizedException(__('Nova Poshta has no service type %1.', $sender . $recipient));
    }
}
