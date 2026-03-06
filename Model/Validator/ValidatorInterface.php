<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Model\Validator;

interface ValidatorInterface
{
    public function validate(\Magento\Sales\Api\Data\OrderInterface $order): \Magento\Framework\Validation\ValidationResult;
}
