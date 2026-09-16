<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Observer;

class ValidateRecaptcha implements \Magento\Framework\Event\ObserverInterface
{
    protected const CAPTCHA_KEY = 'revocation';

    public function __construct(
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\App\ResponseInterface $response,
        protected \Magento\Framework\App\Response\RedirectInterface $redirect,
        protected \Magento\ReCaptchaUi\Model\IsCaptchaEnabledInterface $isCaptchaEnabled,
        protected \Magento\ReCaptchaUi\Model\RequestHandlerInterface $requestHandler
    ) {}

    public function execute(\Magento\Framework\Event\Observer $observer): void
    {
        if (!$this->isCaptchaEnabled->isCaptchaEnabledFor(self::CAPTCHA_KEY)) {
            return;
        }

        $redirectOnFailureUrl = $this->redirect->getRefererUrl();
        $this->requestHandler->execute(self::CAPTCHA_KEY, $this->request, $this->response, $redirectOnFailureUrl);
    }
}
