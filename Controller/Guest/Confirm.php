<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Controller\Guest;

class Confirm implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public function __construct(
        protected \MageSuite\Revocation\Model\Validator\ValidatorInterface $validator,
        protected \MageSuite\Revocation\Model\Processor\ProcessorInterface $revocationProcessor,
        protected \MageSuite\Revocation\Service\GuestTokenOrderResolver $tokenOrderResolver,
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

        $validationResult = $this->validator->validate($order);

        if (!$validationResult->isValid()) {
            foreach ($validationResult->getErrors() as $error) {
                $this->messageManager->addErrorMessage($error);
            }

            return $resultRedirect;
        }

        try {
            $this->revocationProcessor->process($order);
            $this->messageManager->addSuccessMessage(
                __('Order #%1 has been successfully revoked.', $order->getIncrementId())
            );
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $resultRedirect;
    }
}
