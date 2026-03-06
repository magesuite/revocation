<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Model\Validator;

class InStorePickup implements ValidatorInterface
{
    public function __construct(
        protected \Magento\Framework\Validation\ValidationResultFactory $validationResultFactory,
        protected \MageSuite\Revocation\Helper\Configuration $configuration
    ) {}

    public function validate(\Magento\Sales\Api\Data\OrderInterface $order): \Magento\Framework\Validation\ValidationResult
    {
        $errors = [];

        if ($this->configuration->isInStorePickupExcluded((int)$order->getStoreId()) && $this->isInStorePickup($order)) {
            $errors[] = __('Order revocation is not available for pick-in-store orders.');
        }

        return $this->validationResultFactory->create(['errors' => $errors]);
    }

    protected function isInStorePickup(\Magento\Sales\Api\Data\OrderInterface $order): bool
    {
        return $order->getShippingMethod() == \Magento\InventoryInStorePickupShippingApi\Model\Carrier\InStorePickup::DELIVERY_METHOD;
    }
}
