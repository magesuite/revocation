<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Service;

class GuestRevocationSuccessPageRenderer
{
    public function __construct(
        protected \Magento\Framework\Message\ManagerInterface $messageManager,
        protected \Magento\Framework\Controller\Result\RedirectFactory $resultRedirectFactory
    ) {}

    public function render(\Magento\Sales\Api\Data\OrderInterface $order): \Magento\Framework\Controller\ResultInterface
    {
        $this->messageManager->addSuccessMessage(
            __('Order #%1 has been successfully revoked.', $order->getIncrementId())
        );

        return $this->resultRedirectFactory->create()->setPath('revocation/guest/index');
    }
}
