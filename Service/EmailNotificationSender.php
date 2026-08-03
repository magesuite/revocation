<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Service;

class EmailNotificationSender
{
    public function __construct(
        protected \Magento\Framework\Mail\Template\TransportBuilder $transportBuilder,
        protected \MageSuite\Revocation\Helper\Configuration $configuration,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \MageSuite\Revocation\Service\GuestAccessTokenManager $accessTokenManager,
        protected \Magento\Framework\UrlInterface $urlBuilder,
        protected \Psr\Log\LoggerInterface $logger,
        protected \Magento\Framework\Stdlib\DateTime\TimezoneInterface $timezone
    ) {}

    public function sendGuestAccessLink(\Magento\Sales\Api\Data\OrderInterface $order): void
    {
        $storeId = (int)$order->getStoreId();
        $templateId = $this->configuration->getGuestAccessLinkEmailTemplate($storeId);

        if (empty($templateId)) {
            $this->logger->error(
                'Cannot dispatch revocation guest access link email: template is not configured.',
                [
                    'order_id' => $order->getEntityId(),
                    'store_id' => $storeId,
                    'config_path' => \MageSuite\Revocation\Helper\Configuration::XML_PATH_GUEST_ACCESS_LINK_EMAIL_TEMPLATE,
                ]
            );
            return;
        }

        try {
            $transport = $this->transportBuilder
                ->setTemplateIdentifier($templateId)
                ->setTemplateOptions([
                    'area' => \Magento\Framework\App\Area::AREA_FRONTEND,
                    'store' => $storeId,
                ])
                ->setTemplateVars($this->getGuestAccessLinkTemplateVariables($order))
                ->setFromByScope(
                    $this->configuration->getEmailSenderIdentity($storeId),
                    $storeId
                )
                ->addTo($order->getCustomerEmail(), $order->getCustomerName())
                ->getTransport();
            $transport->sendMessage();
        } catch (\Exception $e) {
            $this->logger->error(
                sprintf('Failed to send revocation guest access link email: %s', $e->getMessage()),
                ['order_id' => $order->getEntityId()]
            );
        }
    }

    public function sendCustomerConfirmation(\Magento\Sales\Api\Data\OrderInterface $order): bool
    {
        $storeId = (int)$order->getStoreId();
        $templateId = $this->configuration->getCustomerEmailTemplate($storeId);

        try {
            $transport = $this->transportBuilder
                ->setTemplateIdentifier($templateId)
                ->setTemplateOptions([
                    'area' => \Magento\Framework\App\Area::AREA_FRONTEND,
                    'store' => $storeId,
                ])
                ->setTemplateVars($this->getTemplateVariables($order))
                ->setFromByScope(
                    $this->configuration->getEmailSenderIdentity($storeId),
                    $storeId
                )
                ->addTo($order->getCustomerEmail(), $order->getCustomerName())
                ->getTransport();
            $transport->sendMessage();

            return true;
        } catch (\Exception $e) {
            $this->logger->error(
                sprintf('Failed to send revocation confirmation email: %s', $e->getMessage()),
                ['order_id' => $order->getEntityId()]
            );

            return false;
        }
    }

    public function sendAdminNotification(\Magento\Sales\Api\Data\OrderInterface $order): void
    {
        $storeId = (int)$order->getStoreId();
        $templateId = $this->configuration->getAdminEmailTemplate($storeId);
        $emails = $this->configuration->getAdminNotificationEmails($storeId);

        if (empty($emails)) {
            return;
        }

        foreach ($emails as $adminEmail) {
            try {
                $transport = $this->transportBuilder
                    ->setTemplateIdentifier($templateId)
                    ->setTemplateOptions([
                        'area' => \Magento\Framework\App\Area::AREA_FRONTEND,
                        'store' => $storeId,
                    ])
                    ->setTemplateVars($this->getTemplateVariables($order))
                    ->setFromByScope(
                        $this->configuration->getEmailSenderIdentity($storeId),
                        $storeId
                    )
                    ->addTo($adminEmail)
                    ->getTransport();

                $transport->sendMessage();
            } catch (\Exception $e) {
                $this->logger->error(
                    sprintf('Failed to send revocation admin notification email: %s', $e->getMessage()),
                    ['order_id' => $order->getId()]
                );
            }
        }
    }

    protected function getTemplateVariables(\Magento\Sales\Api\Data\OrderInterface $order): array
    {
        $storeId = (int)$order->getStoreId();

        return [
            'order' => $order,
            'order_id' => $order->getId(),
            'order_increment_id' => $order->getIncrementId(),
            'order_date' => $order->getCreatedAtFormatted(\IntlDateFormatter::MEDIUM),
            'customer_name' => $order->getCustomerName(),
            'customer_email' => $order->getCustomerEmail(),
            'revocation_date' => $this->timezone->formatDateTime(
                $this->timezone->scopeDate(scope: $order->getStore(), includeTime: true),
                \IntlDateFormatter::MEDIUM,
                \IntlDateFormatter::MEDIUM
            ),
            'legal_notice' => $this->configuration->getLegalNoticeText($storeId),
            'store' => $this->storeManager->getStore($storeId),
        ];
    }

    protected function getGuestAccessLinkTemplateVariables(\Magento\Sales\Api\Data\OrderInterface $order): array
    {
        $storeId = (int)$order->getStoreId();
        $token = $this->accessTokenManager->create((int)$order->getEntityId(), $storeId);
        $accessLink = $this->urlBuilder->getUrl(
            'revocation/guest/access',
            [
                '_scope' => $storeId,
                '_nosid' => true,
                'token' => $token,
            ]
        );

        return [
            'order' => $order,
            'order_id' => $order->getId(),
            'order_increment_id' => $order->getIncrementId(),
            'customer_name' => $order->getCustomerName(),
            'customer_email' => $order->getCustomerEmail(),
            'access_link' => $accessLink,
            'expires_in_hours' => $this->configuration->getGuestAccessLinkTtlHours($storeId),
            'store' => $this->storeManager->getStore($storeId),
        ];
    }
}
