<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Model\Validator;

class IsRevokeEnabled implements ValidatorInterface
{
    public function __construct(
        protected \Magento\Framework\Validation\ValidationResultFactory $validationResultFactory,
        protected \MageSuite\Revocation\Helper\Configuration $configuration
    ) {}

    public function validate(\Magento\Sales\Api\Data\OrderInterface $order): \Magento\Framework\Validation\ValidationResult
    {
        $errors = [];

        if (!$this->configuration->isEnabled((int)$order->getStoreId())) {
            $errors[] = __('Order revocation is currently disabled.');
        }

        return $this->validationResultFactory->create(['errors' => $errors]);
    }
}
