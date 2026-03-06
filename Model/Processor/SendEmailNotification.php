<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Model\Processor;

class SendEmailNotification implements ProcessorInterface
{
    public function __construct(
        protected \MageSuite\Revocation\Service\EmailNotificationSender $emailNotificationSender
    ) {}

    public function process(\Magento\Sales\Api\Data\OrderInterface $order): void
    {
        $this->emailNotificationSender->sendCustomerConfirmation($order);
    }
}
