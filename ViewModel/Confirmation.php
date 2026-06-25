<?php

declare(strict_types=1);

namespace MageSuite\Revocation\ViewModel;

class Confirmation implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    public function __construct(
        protected \MageSuite\Revocation\Helper\Configuration $configuration,
        protected \Magento\Framework\Pricing\Helper\Data $pricingHelper,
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

    public function getOrderItems(): array
    {
        $items = [];

        foreach ($this->getOrder()->getAllVisibleItems() as $item) {
            $items[] = [
                'name' => $item->getName(),
                'sku' => $item->getSku(),
                'qty' => (int)$item->getQtyOrdered(),
                'price' => $this->formatPrice((float)$item->getRowTotalInclTax()),
            ];
        }

        return $items;
    }

    public function getSubtotal(): string
    {
        return $this->formatPrice((float)$this->getOrder()->getSubtotalInclTax());
    }

    public function getShippingAmount(): string
    {
        return $this->formatPrice((float)$this->getOrder()->getShippingInclTax());
    }

    public function getDiscountAmount(): ?string
    {
        $discountAmount = (float)$this->getOrder()->getDiscountAmount();

        if ($discountAmount === 0.0) {
            return null;
        }

        return $this->formatPrice($discountAmount);
    }

    public function getCouponCode(): string
    {
        return (string)$this->getOrder()->getCouponCode();
    }

    public function getTaxAmount(): string
    {
        return $this->formatPrice((float)$this->getOrder()->getTaxAmount());
    }

    public function getGrandTotal(): string
    {
        return $this->formatPrice((float)$this->getOrder()->getGrandTotal());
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

    protected function formatPrice(float $amount): string
    {
        return $this->pricingHelper->currency($amount, true, false);
    }
}
