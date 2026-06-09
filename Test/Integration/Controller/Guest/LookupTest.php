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
    protected function setUp(): void
    {
        parent::setUp();
        $this->_objectManager->configure([
            'preferences' => [
                \Magento\Framework\Mail\Template\TransportBuilder::class
                    => \Magento\TestFramework\Mail\Template\TransportBuilderMock::class,
            ],
        ]);
        $this->_objectManager->removeSharedInstance(
            \Magento\Framework\Mail\Template\TransportBuilder::class
        );
    }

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
    public function testLookupWithValidCredentialsRedirectsAndDoesNotLeakOrderData(): void
    {
        $order = $this->getOrder('100000001');

        $this->getRequest()->setMethod('POST');
        $this->getRequest()->setPostValue([
            'email' => $order->getCustomerEmail(),
            'order_number' => $order->getIncrementId()
        ]);

        $this->dispatch('revocation/guest/lookup');

        $this->assertRedirect($this->stringContains('revocation/guest/index'));
        $this->assertStringNotContainsString($order->getIncrementId(), $this->getResponse()->getBody());
    }

    /**
     * @magentoConfigFixture default_store revocation/general/is_enabled 1
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testGuestOrderResolverFindsFixtureOrder(): void
    {
        $order = $this->getOrder('100000001');
        $resolver = $this->_objectManager->get(\MageSuite\Revocation\Service\GuestOrderResolver::class);

        $resolved = $resolver->resolve($order->getCustomerEmail(), $order->getIncrementId());

        $this->assertSame(
            (string)$order->getEntityId(),
            (string)$resolved->getEntityId(),
            'Resolver should find the fixture guest order using its email and increment ID.'
        );
    }

    /**
     * @magentoConfigFixture default_store revocation/general/is_enabled 1
     * @magentoConfigFixture default_store revocation/email/sender_identity general
     * @magentoConfigFixture default_store revocation/email/guest_access_link_template revocation_email_guest_access_link_template
     * @magentoConfigFixture default_store revocation/email/guest_access_link_ttl_hours 24
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testEmailNotificationSenderDispatchesAccessLinkMessage(): void
    {
        $order = $this->getOrder('100000001');

        $sender = $this->_objectManager->get(\MageSuite\Revocation\Service\EmailNotificationSender::class);
        $sender->sendGuestAccessLink($order);

        $sentMessage = $this->_objectManager
            ->get(\Magento\Framework\Mail\Template\TransportBuilder::class)
            ->getSentMessage();
        $this->assertNotNull(
            $sentMessage,
            'Access link email should be dispatched when sender is invoked with an existing order.'
        );
        $this->assertEquals($order->getCustomerEmail(), $sentMessage->getTo()[0]->getEmail());

        $messageBody = $sentMessage->getBody();
        $rawBody = method_exists($messageBody, 'generateMessage')
            ? $messageBody->generateMessage()
            : $messageBody->bodyToString();

        $body = quoted_printable_decode($rawBody);
        $this->assertStringContainsString('revocation/guest/access', $body);
        $this->assertMatchesRegularExpression('#revocation/guest/access[/?][^"\s]*token#', $body);
    }

    /**
     * @magentoConfigFixture default_store revocation/general/is_enabled 1
     * @magentoConfigFixture default_store revocation/email/sender_identity general
     * @magentoConfigFixture default_store revocation/email/guest_access_link_template revocation_email_guest_access_link_template
     */
    public function testLookupWithUnknownCredentialsDoesNotDispatchEmail(): void
    {
        $transportBuilder = $this->_objectManager->get(
            \Magento\Framework\Mail\Template\TransportBuilder::class
        );

        $this->getRequest()->setMethod('POST');
        $this->getRequest()->setPostValue([
            'email' => 'nonexistent@example.com',
            'order_number' => '000000000'
        ]);

        $this->dispatch('revocation/guest/lookup');

        $this->assertRedirect($this->stringContains('revocation/guest/index'));
        $this->assertNull(
            $transportBuilder->getSentMessage(),
            'No email should be dispatched when credentials do not match any order.'
        );
    }

    /**
     * @magentoConfigFixture default_store revocation/general/is_enabled 0
     * @magentoConfigFixture default_store revocation/email/sender_identity general
     * @magentoConfigFixture default_store revocation/email/guest_access_link_template revocation_email_guest_access_link_template
     * @magentoDataFixture Magento/Sales/_files/order.php
     */
    public function testLookupDoesNotDispatchEmailForOrderThatFailsValidation(): void
    {
        $order = $this->getOrder('100000001');

        $transportBuilder = $this->_objectManager->get(
            \Magento\Framework\Mail\Template\TransportBuilder::class
        );

        $this->getRequest()->setMethod('POST');
        $this->getRequest()->setPostValue([
            'email' => $order->getCustomerEmail(),
            'order_number' => $order->getIncrementId()
        ]);

        $this->dispatch('revocation/guest/lookup');

        $this->assertRedirect($this->stringContains('revocation/guest/index'));
        $this->assertNull(
            $transportBuilder->getSentMessage(),
            'No email should be dispatched for an order that the module would reject (revocation disabled).'
        );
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

