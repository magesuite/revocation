<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Controller\Guest;

class Index implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public function __construct(
        protected \Magento\Customer\Model\Session $customerSession,
        protected \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        protected \Magento\Framework\Controller\Result\RedirectFactory $resultRedirectFactory,
        protected \MageSuite\Revocation\Helper\Configuration $configuration
    ) {}

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        if (!$this->configuration->isEnabled()) {
            return $this->resultRedirectFactory->create()->setPath('/');
        }

        if ($this->customerSession->isLoggedIn()) {
            return $this->resultRedirectFactory->create()->setPath('sales/order/history');
        }

        $resultPage = $this->resultPageFactory->create();
        $resultPage->getConfig()->getTitle()->set(__('Revoke Order'));

        return $resultPage;
    }
}
