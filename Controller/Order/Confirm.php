<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Controller\Order;

class Confirm implements \Magento\Sales\Controller\OrderInterface, \Magento\Framework\App\Action\HttpPostActionInterface
{
    public function __construct(
        protected \MageSuite\Revocation\Model\Validator\ValidatorInterface $validator,
        protected \MageSuite\Revocation\Model\Processor\ProcessorInterface $revocationProcessor,
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\Message\ManagerInterface $messageManager,
        protected \Magento\Framework\Controller\Result\RedirectFactory $resultRedirectFactory,
        protected \Magento\Sales\Api\OrderRepositoryInterface $orderRepository,
        protected \Magento\Sales\Controller\AbstractController\OrderViewAuthorizationInterface $orderViewAuthorization,
        protected \MageSuite\Revocation\Helper\Configuration $configuration
    ) {}

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        $orderId = (int)$this->request->getParam('order_id');
        $resultRedirect = $this->resultRedirectFactory->create()
            ->setPath('sales/order/history');

        if (!$orderId) {
            $this->messageManager->addErrorMessage(__('Invalid order.'));
            return $resultRedirect;
        }

        try {
            $order = $this->orderRepository->get($orderId);
        } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('Order not found.'));
            return $resultRedirect;
        }

        if (!$this->configuration->isEnabled((int)$order->getStoreId())) {
            return $resultRedirect;
        }

        if (!$this->orderViewAuthorization->canView($order)) {
            $this->messageManager->addErrorMessage(__('You are not authorized to revoke this order.'));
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
