<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Test\Integration\Controller\Order;

/**
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoAppArea frontend
 */
class RevokeTest extends \Magento\TestFramework\TestCase\AbstractController
{
    protected ?\Magento\Customer\Model\Session $customerSession = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->customerSession = $this->_objectManager->get(\Magento\Customer\Model\Session::class);
    }

    /**
     * @magentoConfigFixture default_store revocation/general/is_enabled 1
     * @magentoConfigFixture default_store revocation/general/revocation_period 14
     * @magentoDataFixture Magento/Sales/_files/order_with_customer.php
     */
    public function testRevokePageRendersForLoggedInCustomer(): void
    {
        $this->customerSession->loginById(1);
        $order = $this->getOrder('100000001');
        $this->dispatch('revocation/order/revoke/order_id/' . $order->getEntityId());
        $this->assertStringContainsString('Revoke Order', $this->getResponse()->getBody());
    }

    /**
     * @magentoDataFixture Magento/Sales/_files/order_with_customer.php
     */
    public function testRevokePageRedirectsForUnauthorizedCustomer(): void
    {
        $this->customerSession->loginById(2);
        $order = $this->getOrder('100000001');
        $this->dispatch('revocation/order/revoke/order_id/' . $order->getEntityId());
        $this->assertRedirect($this->stringContains('sales/order/history'));
    }

    /**
     * @magentoDataFixture Magento/Customer/_files/customer.php
     */
    public function testRevokePageRedirectsForGuestUser(): void
    {
        $this->customerSession->loginById(1);
        $this->dispatch('revocation/order/revoke/order_id/1');
        $this->assertRedirect($this->stringContains('sales/order/history'));
    }

    protected function getOrder(string $incrementId): \Magento\Sales\Api\Data\OrderInterface
    {
        $orderRepository = $this->_objectManager->get(\Magento\Sales\Api\OrderRepositoryInterface::class);
        $searchCriteriaBuilder = $this->_objectManager->get(\Magento\Framework\Api\SearchCriteriaBuilder::class);
        $searchCriteria = $searchCriteriaBuilder
            ->addFilter('increment_id', $incrementId)
            ->create();
        $orders = $orderRepository->getList($searchCriteria)->getItems();

        return reset($orders);
    }
}

