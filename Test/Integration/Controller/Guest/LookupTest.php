<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Test\Integration\Controller\Guest;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppIsolation(true)]
#[\Magento\TestFramework\Fixture\AppArea('frontend')]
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

    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_IS_ENABLED, 1, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_REVOCATION_PERIOD, 14, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    public function testGuestFormPageRenders(): void
    {
        $this->dispatch('revocation/guest/index');

        $this->assertEquals(200, $this->getResponse()->getHttpResponseCode());
        $this->assertStringContainsString('Revoke Your Order', $this->getResponse()->getBody());
    }

    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_IS_ENABLED, 1, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_REVOCATION_PERIOD, 14, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_REQUIRE_EMAIL_CONFIRMATION, 0, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\DataFixture('Magento/Sales/_files/order.php')]
    public function testLookupWithValidCredentialsRendersConfirmationPageWhenEmailConfirmationDisabled(): void
    {
        $order = $this->getOrder('100000001');

        $this->getRequest()->setMethod('POST');
        $this->getRequest()->setPostValue([
            'email' => $order->getCustomerEmail(),
            'order_number' => $order->getIncrementId(),
            'privacy_policy' => '1'
        ]);

        $this->dispatch('revocation/guest/lookup');

        $this->assertEquals(200, $this->getResponse()->getHttpResponseCode());
        $this->assertStringContainsString($order->getIncrementId(), $this->getResponse()->getBody());

        $transportBuilder = $this->_objectManager->get(
            \Magento\Framework\Mail\Template\TransportBuilder::class
        );
        $this->assertNull(
            $transportBuilder->getSentMessage(),
            'No access link email should be dispatched when email confirmation is disabled.'
        );
    }

    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_IS_ENABLED, 1, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_REVOCATION_PERIOD, 14, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\DataFixture('Magento/Sales/_files/order.php')]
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

    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_IS_ENABLED, 1, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\DataFixture('Magento/Sales/_files/order.php')]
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

    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_IS_ENABLED, 1, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_EMAIL_SENDER, 'general', \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_GUEST_ACCESS_LINK_EMAIL_TEMPLATE, 'revocation_email_guest_access_link_template', \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_GUEST_ACCESS_LINK_TTL_HOURS, 24, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\DataFixture('Magento/Sales/_files/order.php')]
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

    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_IS_ENABLED, 1, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_EMAIL_SENDER, 'general', \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_GUEST_ACCESS_LINK_EMAIL_TEMPLATE, 'revocation_email_guest_access_link_template', \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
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

    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_IS_ENABLED, 0, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_EMAIL_SENDER, 'general', \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_GUEST_ACCESS_LINK_EMAIL_TEMPLATE, 'revocation_email_guest_access_link_template', \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\DataFixture('Magento/Sales/_files/order.php')]
    public function testLookupWhenRevocationDisabledRedirectsWithoutDispatchingEmail(): void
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

        $this->assertRedirect();
        $this->assertNull(
            $transportBuilder->getSentMessage(),
            'No email should be dispatched when the revocation feature is disabled.'
        );
    }

    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_IS_ENABLED, 1, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    public function testLookupWithInvalidCredentialsRedirects(): void
    {
        $this->getRequest()->setMethod('POST');
        $this->getRequest()->setPostValue([
            'email' => 'nonexistent@example.com',
            'order_number' => '000000000'
        ]);

        $this->dispatch('revocation/guest/lookup');

        $this->assertRedirect($this->stringContains('revocation/guest/index'));

        $messages = $this->getCurrentSessionMessages();
        $this->assertCount(1, $messages);
        $this->assertSame(\Magento\Framework\Message\MessageInterface::TYPE_SUCCESS, $messages[0]->getType());
    }

    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_IS_ENABLED, 1, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_REQUIRE_EMAIL_CONFIRMATION, 0, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
    public function testLookupWithInvalidCredentialsShowsNoOrderFoundErrorWhenEmailConfirmationDisabled(): void
    {
        $this->getRequest()->setMethod('POST');
        $this->getRequest()->setPostValue([
            'email' => 'nonexistent@example.com',
            'order_number' => '000000000'
        ]);

        $this->dispatch('revocation/guest/lookup');

        $this->assertRedirect($this->stringContains('revocation/guest/index'));

        $messages = $this->getCurrentSessionMessages();
        $this->assertCount(1, $messages);
        $this->assertSame(\Magento\Framework\Message\MessageInterface::TYPE_ERROR, $messages[0]->getType());
        $this->assertStringContainsString('No order found', (string)$messages[0]->getText());
    }

    #[\Magento\TestFramework\Fixture\Config(\MageSuite\Revocation\Helper\Configuration::XML_PATH_IS_ENABLED, 1, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, 'default')]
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

    protected function getCurrentSessionMessages(): array
    {
        return $this->_objectManager->get(\Magento\Framework\Message\ManagerInterface::class)
            ->getMessages()
            ->getItems();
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
