<?php

declare(strict_types=1);

namespace MageSuite\Revocation\ViewModel;

class GuestForm implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    public function __construct(
        protected \Magento\Framework\UrlInterface $urlBuilder
    ) {}

    public function getFormActionUrl(): string
    {
        return $this->urlBuilder->getUrl('revocation/guest/lookup');
    }
}

