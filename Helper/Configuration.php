<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Helper;

class Configuration
{
    public const XML_PATH_IS_ENABLED = 'revocation/general/is_enabled';
    public const XML_PATH_REVOCATION_PERIOD = 'revocation/general/revocation_period';
    public const XML_PATH_IGNORE_PICK_IN_STORE = 'revocation/general/ignore_pick_in_store';
    public const XML_PATH_REQUIRE_EMAIL_CONFIRMATION = 'revocation/general/require_email_confirmation';
    public const XML_PATH_ADMIN_EMAIL = 'revocation/email/admin_notification_email';
    public const XML_PATH_EMAIL_SENDER = 'revocation/email/sender_identity';
    public const XML_PATH_CUSTOMER_EMAIL_TEMPLATE = 'revocation/email/customer_template';
    public const XML_PATH_ADMIN_EMAIL_TEMPLATE = 'revocation/email/admin_template';
    public const XML_PATH_GUEST_ACCESS_LINK_EMAIL_TEMPLATE = 'revocation/email/guest_access_link_template';
    public const XML_PATH_GUEST_ACCESS_LINK_TTL_HOURS = 'revocation/email/guest_access_link_ttl_hours';
    public const DEFAULT_GUEST_ACCESS_LINK_TTL_HOURS = 24;
    public const XML_PATH_LEGAL_NOTICE = 'revocation/legal/legal_notice';

    public function __construct(
        protected \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        protected \Magento\Framework\App\DeploymentConfig $deploymentConfig
    ) {}

    public function signValue(string $value): string
    {
        return hash_hmac('sha256', $value, $this->getSigningKey());
    }

    protected function getSigningKey(): string
    {
        return (string)$this->deploymentConfig->get('crypt/key');
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_IS_ENABLED,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getRevocationPeriodDays(?int $storeId = null): int
    {
        return (int)$this->scopeConfig->getValue(
            self::XML_PATH_REVOCATION_PERIOD,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isInStorePickupExcluded(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_IGNORE_PICK_IN_STORE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isEmailConfirmationRequired(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_REQUIRE_EMAIL_CONFIRMATION,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getAdminNotificationEmails(?int $storeId = null): array
    {
        $value = (string)$this->scopeConfig->getValue(
            self::XML_PATH_ADMIN_EMAIL,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        if (empty($value)) {
            return [];
        }

        return array_map('trim', explode(',', $value));
    }

    public function getEmailSenderIdentity(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_EMAIL_SENDER,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getCustomerEmailTemplate(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_CUSTOMER_EMAIL_TEMPLATE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getAdminEmailTemplate(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_ADMIN_EMAIL_TEMPLATE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getGuestAccessLinkEmailTemplate(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_GUEST_ACCESS_LINK_EMAIL_TEMPLATE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function getGuestAccessLinkTtlHours(?int $storeId = null): int
    {
        $configured = (int)$this->scopeConfig->getValue(
            self::XML_PATH_GUEST_ACCESS_LINK_TTL_HOURS,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $configured > 0 ? $configured : self::DEFAULT_GUEST_ACCESS_LINK_TTL_HOURS;
    }

    public function getLegalNoticeText(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_LEGAL_NOTICE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}
