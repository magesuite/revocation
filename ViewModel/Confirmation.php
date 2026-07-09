<?php

declare(strict_types=1);

namespace MageSuite\Revocation\ViewModel;

class Confirmation implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    public function __construct(
        protected \MageSuite\Revocation\Helper\Configuration $configuration,
        protected \Magento\Framework\UrlInterface $urlBuilder,
        protected \Magento\Framework\Registry $coreRegistry
    ) {}

    public function getOrder(): ?\Magento\Sales\Api\Data\OrderInterface
    {
        return $this->coreRegistry->registry('current_order');
    }

    public function getOrderIncrementId(): string
    {
        return (string)$this->getOrder()->getIncrementId();
    }

    public function getOrderDate(): string
    {
        return (string)$this->getOrder()->getCreatedAt();
    }

    public function getLegalNoticeText(): string
    {
        $storeId = (int)$this->getOrder()->getStoreId();

        return $this->configuration->getLegalNoticeText($storeId);
    }

    public function getConfirmUrl(): string
    {
        return $this->urlBuilder->getUrl('revocation/order/confirm');
    }

    public function getGuestConfirmUrl(): string
    {
        return $this->urlBuilder->getUrl('revocation/guest/confirm');
    }

    public function getGuestAccessToken(): string
    {
        return (string)$this->coreRegistry->registry('current_revocation_access_token');
    }
}
