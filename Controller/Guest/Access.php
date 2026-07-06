<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Controller\Guest;

class Access implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public function __construct(
        protected \MageSuite\Revocation\Service\GuestTokenOrderResolver $tokenOrderResolver,
        protected \MageSuite\Revocation\Model\Validator\ValidatorInterface $validator,
        protected \Magento\Customer\Model\Session $customerSession,
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\Message\ManagerInterface $messageManager,
        protected \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        protected \Magento\Framework\Controller\Result\RedirectFactory $resultRedirectFactory,
        protected \Magento\Framework\Registry $coreRegistry,
        protected \MageSuite\Revocation\Helper\Configuration $configuration
    ) {}

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->resultRedirectFactory->create()->setPath('sales/order/history');
        }

        $resultRedirect = $this->resultRedirectFactory->create()->setPath('revocation/guest/index');
        $token = (string)$this->request->getParam('token');
        $order = $this->tokenOrderResolver->resolve($token);

        if ($order === null) {
            $this->messageManager->addErrorMessage(
                __('This revocation link is invalid or has expired. Please request a new one.')
            );
            return $resultRedirect;
        }

        if (!$this->configuration->isEnabled((int)$order->getStoreId())) {
            return $this->resultRedirectFactory->create()->setPath('/');
        }

        $validationResult = $this->validator->validate($order);

        if (!$validationResult->isValid()) {
            foreach ($validationResult->getErrors() as $error) {
                $this->messageManager->addErrorMessage($error);
            }

            return $resultRedirect;
        }

        $this->coreRegistry->register('current_order', $order);
        $this->coreRegistry->register('current_revocation_access_token', $token);
        $resultPage = $this->resultPageFactory->create();
        $resultPage->getConfig()->getTitle()->set(
            __('Confirm Revocation - Order #%1', $order->getIncrementId())
        );

        return $resultPage;
    }
}
