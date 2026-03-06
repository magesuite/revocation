<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Model;

class RevokeProcessor implements Processor\ProcessorInterface
{
    protected array $processorList;

    public function __construct(
        protected \Magento\Framework\ObjectManagerInterface $objectManager,
        array $processorList = []
    ) {
        $this->processorList = array_filter($processorList, fn(array $processor): bool => empty($processor['disabled']));
        usort($this->processorList, [$this, 'compareSortOrder']);
    }

    public function process(\Magento\Sales\Api\Data\OrderInterface $order): void
    {
        foreach ($this->processorList as $processor) {
            $class = $this->objectManager->get($processor['class']);

            if (!$class instanceof Processor\ProcessorInterface) {
                throw new \InvalidArgumentException('Invalid processor instance');
            }

            $class->process($order);
        }
    }

    protected function compareSortOrder(array $firstElement, array $secondElement): int
    {
        return (int)$firstElement['sortOrder'] <=> (int)$secondElement['sortOrder'];
    }
}
