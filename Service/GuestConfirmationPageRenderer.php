<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Service;

class GuestConfirmationPageRenderer
{
    public function __construct(
        protected \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        protected \Magento\Framework\Registry $coreRegistry
    ) {}

    public function render(\Magento\Sales\Api\Data\OrderInterface $order, string $accessToken): \Magento\Framework\View\Result\Page
    {
        $this->coreRegistry->register('current_order', $order);
        $this->coreRegistry->register('current_revocation_access_token', $accessToken);

        $resultPage = $this->resultPageFactory->create();
        $resultPage->getConfig()->getTitle()->set(
            __('Confirm Revocation - Order #%1', $order->getIncrementId())
        );

        return $resultPage;
    }
}
