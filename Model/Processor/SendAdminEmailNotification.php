<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Model\Processor;

class SendAdminEmailNotification implements ProcessorInterface
{
    public function __construct(
        protected \MageSuite\Revocation\Service\EmailNotificationSender $emailNotificationSender
    ) {}

    public function process(\Magento\Sales\Api\Data\OrderInterface $order): void
    {
        $this->emailNotificationSender->sendAdminNotification($order);
    }
}
