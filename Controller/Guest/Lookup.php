<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Controller\Guest;

class Lookup implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public function __construct(
        protected \MageSuite\Revocation\Service\GuestOrderResolver $guestOrderResolver,
        protected \MageSuite\Revocation\Model\Validator\ValidatorInterface $validator,
        protected \Magento\Customer\Model\Session $customerSession,
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\Message\ManagerInterface $messageManager,
        protected \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        protected \Magento\Framework\Controller\Result\RedirectFactory $resultRedirectFactory,
        protected \Magento\Framework\Validator\EmailAddress $emailValidator,
        protected \Magento\Framework\Registry $coreRegistry
    ) {}

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->resultRedirectFactory->create()->setPath('sales/order/history');
        }

        $email = (string)$this->request->getParam('email');
        $incrementId = (string)$this->request->getParam('order_number');
        $resultRedirect = $this->resultRedirectFactory->create()->setPath('revocation/guest/index');

        if (!$this->emailValidator->isValid($email) || empty($incrementId)) {
            $this->messageManager->addErrorMessage(__('Please provide both email address and order number.'));
            return $resultRedirect;
        }

        try {
            $order = $this->guestOrderResolver->resolve($email, $incrementId);
        } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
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
        $resultPage->getConfig()->getTitle()->set(__('Confirm Revocation - Order #%1', $order->getIncrementId()));

        return $resultPage;
    }
}
