<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Controller\Order;

class Revoke implements \Magento\Sales\Controller\OrderInterface, \Magento\Framework\App\Action\HttpGetActionInterface
{
    public function __construct(
        protected \MageSuite\Revocation\Model\Validator\ValidatorInterface $validator,
        protected \Magento\Sales\Api\OrderRepositoryInterface $orderRepository,
        protected \Magento\Sales\Controller\AbstractController\OrderViewAuthorizationInterface $orderViewAuthorization,
        protected \Magento\Framework\Controller\Result\RedirectFactory $resultRedirectFactory,
        protected \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        protected \Magento\Framework\Message\ManagerInterface $messageManager,
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\Registry $coreRegistry,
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

        $this->coreRegistry->register('current_order', $order);
        $resultPage = $this->resultPageFactory->create();
        $resultPage->getConfig()->getTitle()->set(__('Revoke Order #%1', $order->getIncrementId()));

        return $resultPage;
    }
}
