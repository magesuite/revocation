<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Test\Integration\Controller\Guest;

/**
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoAppArea frontend
 */
class LookupTest extends \Magento\TestFramework\TestCase\AbstractController
{
    /**
     * @magentoConfigFixture default_store revocation/general/is_enabled 1
     * @magentoConfigFixture default_store revocation/general/revocation_period 14
     */
    public function testGuestFormPageRenders(): void
    {
        $this->dispatch('revocation/guest/index');

        $this->assertEquals(200, $this->getResponse()->getHttpResponseCode());
        $this->assertStringContainsString('Revoke Your Order', $this->getResponse()->getBody());
    }

    /**
     * @magentoConfigFixture default_store revocation/general/is_enabled 1
     * @magentoConfigFixture default_store revocation/general/revocation_period 14
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testLookupWithValidCredentials(): void
    {
        $order = $this->getOrder('100000001');

        $this->getRequest()->setMethod('POST');
        $this->getRequest()->setPostValue([
            'email' => $order->getCustomerEmail(),
            'order_number' => $order->getIncrementId()
        ]);

        $this->dispatch('revocation/guest/lookup');

        $this->assertEquals(200, $this->getResponse()->getHttpResponseCode());
    }

    /**
     * @magentoConfigFixture default_store revocation/general/is_enabled 1
     */
    public function testLookupWithInvalidCredentialsRedirects(): void
    {
        $this->getRequest()->setMethod('POST');
        $this->getRequest()->setPostValue([
            'email' => 'nonexistent@example.com',
            'order_number' => '000000000'
        ]);

        $this->dispatch('revocation/guest/lookup');

        $this->assertRedirect($this->stringContains('revocation/guest/index'));
    }

    /**
     * @magentoConfigFixture default_store revocation/general/is_enabled 1
     */
    public function testLookupWithEmptyFieldsRedirects(): void
    {
        $this->getRequest()->setMethod('POST');
        $this->getRequest()->setPostValue([
            'email' => '',
            'order_number' => ''
        ]);
        $this->dispatch('revocation/guest/lookup');
        $this->assertRedirect($this->stringContains('revocation/guest/index'));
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

