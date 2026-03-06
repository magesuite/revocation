<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Controller\Guest;

class Confirm implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public function __construct(
        protected \MageSuite\Revocation\Model\Validator\ValidatorInterface $validator,
        protected \MageSuite\Revocation\Model\Processor\ProcessorInterface $revocationProcessor,
        protected \Magento\Customer\Model\Session $customerSession,
        protected \Magento\Sales\Api\OrderRepositoryInterface $orderRepository,
        protected \Magento\Framework\Controller\Result\RedirectFactory $resultRedirectFactory,
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\Message\ManagerInterface $messageManager
    ) {}

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->resultRedirectFactory->create()->setPath('sales/order/history');
        }

        $orderId = (int)$this->request->getParam('order_id');
        $token = (string)$this->request->getParam('token');
        $resultRedirect = $this->resultRedirectFactory->create()->setPath('revocation/guest/index');

        if (!$orderId || empty($token)) {
            $this->messageManager->addErrorMessage(__('Invalid request.'));
            return $resultRedirect;
        }

        try {
            $order = $this->orderRepository->get($orderId);

            if ($order->getProtectCode() !== $token) {
                throw new \Magento\Framework\Exception\LocalizedException(__('Invalid request.'));
            }
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('Order not found.'));
            return $resultRedirect;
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

