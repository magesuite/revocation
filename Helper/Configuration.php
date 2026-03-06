<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Helper;

class Configuration
{
    public const XML_PATH_IS_ENABLED = 'revocation/general/is_enabled';
    public const XML_PATH_REVOCATION_PERIOD = 'revocation/general/revocation_period';
    public const XML_PATH_IGNORE_PICK_IN_STORE = 'revocation/general/ignore_pick_in_store';
    public const XML_PATH_ADMIN_EMAIL = 'revocation/email/admin_notification_email';
    public const XML_PATH_EMAIL_SENDER = 'revocation/email/sender_identity';
    public const XML_PATH_CUSTOMER_EMAIL_TEMPLATE = 'revocation/email/customer_template';
    public const XML_PATH_ADMIN_EMAIL_TEMPLATE = 'revocation/email/admin_template';
    public const XML_PATH_LEGAL_NOTICE = 'revocation/legal/legal_notice';

    public function __construct(
        protected \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
    ) {}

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

    public function getLegalNoticeText(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_LEGAL_NOTICE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}

