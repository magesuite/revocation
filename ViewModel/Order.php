<?php

declare(strict_types=1);

namespace MageSuite\Revocation\ViewModel;

class Order implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    public function __construct(
        protected \MageSuite\Revocation\Model\Validator\ValidatorInterface $validator,
        protected \MageSuite\Revocation\Helper\Configuration $configuration,
        protected \Magento\Framework\UrlInterface $urlBuilder
    ) {}

    public function isValid(\Magento\Sales\Api\Data\OrderInterface $order): bool
    {
        return $this->validator->validate($order)->isValid();
    }

    public function getReason(\Magento\Sales\Api\Data\OrderInterface $order): string
    {
        return implode(' ', $this->validator->validate($order)->getErrors());
    }

    public function getRevocationUrl(\Magento\Sales\Api\Data\OrderInterface $order): string
    {
        return $this->urlBuilder->getUrl('revocation/order/revoke', [
            'order_id' => $order->getId(),
        ]);
    }
}

