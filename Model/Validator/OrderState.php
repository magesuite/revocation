<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Model\Validator;

class OrderState implements ValidatorInterface
{
    protected const NON_REVOCABLE_STATES = [
        \Magento\Sales\Model\Order::STATE_CANCELED,
        \Magento\Sales\Model\Order::STATE_CLOSED,
        \Magento\Sales\Model\Order::STATE_HOLDED,
    ];

    public function __construct(
        protected \Magento\Framework\Validation\ValidationResultFactory $validationResultFactory
    ) {}

    public function validate(\Magento\Sales\Api\Data\OrderInterface $order): \Magento\Framework\Validation\ValidationResult
    {
        $errors = [];

        if (in_array($order->getState(), self::NON_REVOCABLE_STATES, true)) {
            $errors[] = __('This order status does not allow revocation.');
        }

        return $this->validationResultFactory->create(['errors' => $errors]);
    }
}
