<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Service;

class GuestRevocationConfirmer
{
    public function __construct(
        protected \MageSuite\Revocation\Model\Validator\ValidatorInterface $validator,
        protected \MageSuite\Revocation\Model\Processor\ProcessorInterface $revocationProcessor
    ) {}

    public function confirm(\Magento\Sales\Api\Data\OrderInterface $order): \Magento\Framework\DataObject
    {
        $result = new \Magento\Framework\DataObject();
        $validationResult = $this->validator->validate($order);

        if (!$validationResult->isValid()) {
            return $result->setData('errors', $validationResult->getErrors());
        }

        try {
            $this->revocationProcessor->process($order);
            return $result->setData('order', $order);
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            return $result->setData('errors', [$e->getMessage()]);
        }
    }
}
