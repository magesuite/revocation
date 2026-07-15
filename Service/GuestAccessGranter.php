<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Service;

class GuestAccessGranter
{
    public function __construct(
        protected \MageSuite\Revocation\Service\EmailNotificationSender $emailNotificationSender,
        protected \MageSuite\Revocation\Service\GuestAccessTokenManager $accessTokenManager,
        protected \MageSuite\Revocation\Service\GuestConfirmationPageRenderer $confirmationPageRenderer,
        protected \MageSuite\Revocation\Helper\Configuration $configuration
    ) {}

    public function grantAccess(\Magento\Sales\Api\Data\OrderInterface $order): ?\Magento\Framework\Controller\ResultInterface
    {
        $storeId = (int)$order->getStoreId();

        if (!$this->configuration->isEmailConfirmationRequired($storeId)) {
            $accessToken = $this->accessTokenManager->create((int)$order->getEntityId(), $storeId);

            return $this->confirmationPageRenderer->render($order, $accessToken);
        }

        $this->emailNotificationSender->sendGuestAccessLink($order);

        return null;
    }
}
