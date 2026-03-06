<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Model\Validator;

class RevocationPeriodDays implements ValidatorInterface
{
    public function __construct(
        protected \Magento\Framework\Validation\ValidationResultFactory $validationResultFactory,
        protected \MageSuite\Revocation\Helper\Configuration $configuration,
        protected \Magento\Framework\Stdlib\DateTime\TimezoneInterface $timezone
    ) {}

    public function validate(\Magento\Sales\Api\Data\OrderInterface $order): \Magento\Framework\Validation\ValidationResult
    {
        $errors = [];
        $revocationPeriodDays = $this->configuration->getRevocationPeriodDays((int)$order->getStoreId());
        $createdAt = $order->getCreatedAt();
        $orderDate = $this->timezone->date(new \DateTime($createdAt));
        $currentDate = $this->timezone->date();
        $daysSinceCreation = (int)$currentDate->diff($orderDate)->days;

        if ($revocationPeriodDays > 0 && $daysSinceCreation > $revocationPeriodDays) {
            $errors[] = __(
                'The revocation period of %1 days has expired. The order was placed %2 days ago.',
                $revocationPeriodDays,
                $daysSinceCreation
            );
        }

        return $this->validationResultFactory->create(['errors' => $errors]);
    }
}
