<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Controller\Guest;

class Lookup implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public function __construct(
        protected \MageSuite\Revocation\Service\GuestOrderResolver $guestOrderResolver,
        protected \MageSuite\Revocation\Service\GuestAccessGranter $guestAccessGranter,
        protected \MageSuite\Revocation\Model\Validator\ValidatorInterface $validator,
        protected \Magento\Customer\Model\Session $customerSession,
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\Message\ManagerInterface $messageManager,
        protected \Magento\Framework\Controller\Result\RedirectFactory $resultRedirectFactory,
        protected \Magento\Framework\Validator\EmailAddress $emailValidator,
        protected \Psr\Log\LoggerInterface $logger,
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

        $email = (string)$this->request->getParam('email');
        $incrementId = (string)$this->request->getParam('order_number');
        $resultRedirect = $this->resultRedirectFactory->create()->setPath('revocation/guest/index');

        if (!$this->emailValidator->isValid($email) || empty($incrementId)) {
            $this->messageManager->addErrorMessage(__('Please provide both email address and order number.'));
            return $resultRedirect;
        }

        $order = $this->resolveEligibleOrder($email, $incrementId);

        if ($order === null) {
            if ($this->configuration->isEmailConfirmationRequired()) {
                $this->messageManager->addSuccessMessage(
                    __('If the provided email and order number match an order in our system, you will receive an email with instructions to continue the revocation. Please check your inbox.')
                );
                return $resultRedirect;
            }

            $this->messageManager->addErrorMessage(
                __('No order found. Please check your order number and email address and try again.')
            );
            return $resultRedirect;
        }

        $accessResult = $this->guestAccessGranter->grantAccess($order);

        if ($accessResult !== null) {
            return $accessResult;
        }

        $this->messageManager->addSuccessMessage(
            __('If the provided email and order number match an order in our system, you will receive an email with instructions to continue the revocation. Please check your inbox.')
        );

        return $resultRedirect;
    }

    protected function resolveEligibleOrder(string $email, string $incrementId): ?\Magento\Sales\Api\Data\OrderInterface
    {
        try {
            $order = $this->guestOrderResolver->resolve($email, $incrementId);
        } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
            $this->logger->info(
                'Revocation guest lookup did not match any order; no access granted.'
            );
            return null;
        }

        $validationResult = $this->validator->validate($order);

        if (!$validationResult->isValid()) {
            $this->logger->info(
                'Revocation guest lookup matched an order that is not eligible for revocation; no access granted.',
                [
                    'order_id' => $order->getEntityId(),
                    'errors' => array_map('strval', $validationResult->getErrors()),
                ]
            );
            return null;
        }

        return $order;
    }
}
