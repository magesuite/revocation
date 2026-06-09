<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Controller\Guest;

class Access implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public function __construct(
        protected \MageSuite\Revocation\Service\GuestAccessTokenManager $accessTokenManager,
        protected \MageSuite\Revocation\Model\Validator\ValidatorInterface $validator,
        protected \Magento\Sales\Api\OrderRepositoryInterface $orderRepository,
        protected \Magento\Customer\Model\Session $customerSession,
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\Message\ManagerInterface $messageManager,
        protected \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        protected \Magento\Framework\Controller\Result\RedirectFactory $resultRedirectFactory,
        protected \Magento\Framework\Registry $coreRegistry
    ) {}

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->resultRedirectFactory->create()->setPath('sales/order/history');
        }

        $resultRedirect = $this->resultRedirectFactory->create()->setPath('revocation/guest/index');
        $token = (string)$this->request->getParam('token');
        $payload = $this->accessTokenManager->validate($token);

        if ($payload === null) {
            $this->messageManager->addErrorMessage(
                __('This revocation link is invalid or has expired. Please request a new one.')
            );
            return $resultRedirect;
        }

        try {
            $order = $this->orderRepository->get((int)$payload['order_id']);
        } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(
                __('This revocation link is invalid or has expired. Please request a new one.')
            );
            return $resultRedirect;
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
