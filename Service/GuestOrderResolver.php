<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Service;

class GuestOrderResolver
{
    public function __construct(
        protected \Magento\Sales\Api\OrderRepositoryInterface $orderRepository,
        protected \Magento\Framework\Api\SearchCriteriaBuilder $searchCriteriaBuilder,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager
    ) {}

    public function resolve(string $email, string $orderIncrementId): \Magento\Sales\Api\Data\OrderInterface
    {
        $searchCriteria = $this->searchCriteriaBuilder
            ->addFilter('store_id', $this->storeManager->getStore()->getId())
            ->addFilter('increment_id', $orderIncrementId)
            ->addFilter('customer_email', $email)
            ->setPageSize(1)
            ->create();
        $list = $this->orderRepository->getList($searchCriteria);

        if ($list->getTotalCount() == 0) {
            throw new \Magento\Framework\Exception\NoSuchEntityException(__('Order not found.'));
        }

        $items = $list->getItems();

        return array_pop($items);
    }
}
