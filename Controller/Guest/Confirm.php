<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Controller\Guest;

class Confirm implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public function __construct(
        protected \MageSuite\Revocation\Service\GuestTokenOrderResolver $tokenOrderResolver,
        protected \MageSuite\Revocation\Service\GuestRevocationConfirmer $revocationConfirmer,
        protected \MageSuite\Revocation\Service\GuestRevocationSuccessPageRenderer $successPageRenderer,
        protected \Magento\Customer\Model\Session $customerSession,
        protected \Magento\Framework\Controller\Result\RedirectFactory $resultRedirectFactory,
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\Message\ManagerInterface $messageManager,
        protected \MageSuite\Revocation\Helper\Configuration $configuration
    ) {}

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->resultRedirectFactory->create()->setPath('sales/order/history');
        }

        $orderId = (int)$this->request->getParam('order_id');
        $accessToken = (string)$this->request->getParam('access_token');
        $resultRedirect = $this->resultRedirectFactory->create()->setPath('revocation/guest/index');

        if (!$orderId || empty($accessToken)) {
            $this->messageManager->addErrorMessage(__('Invalid request.'));
            return $resultRedirect;
        }

        $order = $this->tokenOrderResolver->resolve($accessToken, $orderId);

        if ($order === null) {
            $this->messageManager->addErrorMessage(
                __('This revocation link is invalid or has expired. Please request a new one.')
            );
            return $resultRedirect;
        }

        if (!$this->configuration->isEnabled((int)$order->getStoreId())) {
            return $this->resultRedirectFactory->create()->setPath('/');
        }

        $confirmationResult = $this->revocationConfirmer->confirm($order);
        $errors = $confirmationResult->getData('errors');

        if ($errors) {
            foreach ($errors as $error) {
                $this->messageManager->addErrorMessage($error);
            }

            return $resultRedirect;
        }

        return $this->successPageRenderer->render($order);
    }
}
