<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Model\Processor;

interface ProcessorInterface
{
    public function process(\Magento\Sales\Api\Data\OrderInterface $order): void;
}
