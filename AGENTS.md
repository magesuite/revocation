# MageSuite_Revocation

## Overview

- Module: `MageSuite_Revocation`
- Namespace: `MageSuite\Revocation`
- Package: `creativestyle/magesuite-revocation`
- GitLab repo: `magesuite/revocation`
- Project: reusable MageSuite module (rolled out to several client projects for the EU "revocation button" requirement: MGS-5616, MOV-1070, LOWA-871, FC-422, RK-2268, ZJ-696)
- Depends on:
  - `Magento_Sales`: order repository, `OrderViewAuthorizationInterface`, `Controller\Order\Plugin\Authentication`, order history extra column containers, order items/totals blocks
  - `Magento_Tax`, `Magento_Weee`: tax and WEEE total blocks on the confirmation page
  - `Magento_Customer`: customer session (logged-in customers are sent away from the guest flow)
  - `Magento_Email`: email templates
  - `MageSuite_ThemeHelpers`: `Block\Icon` in the disabled-button markup
  - not declared in `module.xml`: `Magento_InventoryInStorePickupShippingApi` (carrier constant in `Model/Validator/InStorePickup.php`), `Magento_ReCaptchaUi` / `Magento_ReCaptchaFrontendUi` / `Magento_ReCaptchaAdminUi` (guest form captcha)
  - theme-creativeshop (not declared): `css/cms.css`, `css/customer.css`, `images/icons/tooltip/icon-tooltip-info.svg`, `cs-*` styling
- Admin config: MageSuite tab, section `revocation` (groups `general`, `email`, `legal`); plus field `recaptcha_frontend/type_for/revocation`
- ACL: `MageSuite_Revocation::config` (config section); `MageSuite_Revocation::revocation` (only used by the unused admin listing)
- Config reader: `Helper/Configuration.php`

## Summary

Adds the EU-mandated two-step "revoke order" (withdrawal) button to the storefront: logged-in customers get a "Revoke order" column in My Orders, guests get a lookup form at `/revocation/guest/index` (email + order number, optional reCAPTCHA) with either an HMAC-signed, time-limited email access link or a direct confirmation page. Eligibility is checked by a validator chain (enabled flag, order state, pick-in-store exclusion, revocation period in days). Confirming a revocation only sends emails through a processor chain (admin notification and customer confirmation with a configurable legal notice); the order itself is not changed and nothing is stored.

## Features

### 1. Eligibility validator chain (MGS-5616, ZJ-696)

- Entry: `Model/ValidatorChain.php`, preference for `Model/Validator/ValidatorInterface` in `etc/di.xml` (global); validators injected as `validators` array
- Config: `revocation/general/is_enabled` default `0`, `revocation_period` default `14`, `ignore_pick_in_store` default `1` (all store scope)
- Logic:
  - order of `di.xml` items: `is_revoke_enabled`, `order_state` (canceled, closed, holded are blocked), `in_store_pickup` (shipping method `instore_pickup`), `revocation_period_days`; the first failing validator wins and only its error is shown
  - period counted in full days between `created_at` and now in the store timezone; `0` disables the period check
  - used by every controller, by the My Orders button (`ViewModel/Order.php`, validated twice per row: `isValid()` + `getReason()`) and by the guest lookup
- Gotchas:
  - `InStorePickup` references `\Magento\InventoryInStorePickupShippingApi\Model\Carrier\InStorePickup::DELIVERY_METHOD` without a sequence or composer dependency; a shop without that MSI module fails with a class-not-found error
  - no product-level exclusions (custom-made goods, digital goods, B2B) although the tickets list them; projects add validators through the `validators` argument

### 2. Logged-in revocation (MGS-5616, ZJ-738, MGS-5741)

- Entry: `view/frontend/layout/sales_order_history.xml` adds `revoke_button.phtml` to `sales.order.history.extra.container` and `column_header.phtml` to `sales.order.history.extra.column.header`, both `ifconfig="revocation/general/is_enabled"`; `Controller/Order/Revoke.php` (GET, page `revocation_order_revoke`), `Controller/Order/Confirm.php` (POST)
- Logic:
  - both controllers implement `\Magento\Sales\Controller\OrderInterface` and get `\Magento\Sales\Controller\Order\Plugin\Authentication` (`etc/di.xml`), so guests are sent to login; ownership checked with `OrderViewAuthorizationInterface::canView()`
  - ineligible orders show a disabled label plus an info button that opens a singleton `Magento_Ui` modal with the reason (`view/frontend/web/js/revocation-reason-modal.js`, initialised from the column header template); the reason is also in a visually hidden span for screen readers
  - the confirmation page shows order number, date, core order items and totals (`revocation_order_summary.xml`, P2G-2893 / MGS-5745: core blocks so custom totals and coupons show) and the legal notice
- Gotchas:
  - the legal notice is output raw (`/* @noEscape */`) in `templates/order/revoke/confirm.phtml` to allow HTML (NKD-6179), but escaped in `templates/guest/confirm.phtml`, so HTML tags show as text for guests
  - the button stays available after a revocation; submitting again resends the emails

### 3. Guest revocation flow (ZJ-696, RK-2268, FC-422)

- Entry: `etc/frontend/routes.xml` front name `revocation`; `Controller/Guest/Index.php` (form), `Lookup.php` (POST), `Access.php` (GET, `token` param), `Confirm.php` (POST, `order_id` + `access_token`); layouts `revocation_guest_index.xml`, `revocation_guest_lookup.xml`, `revocation_guest_access.xml`
- Config: `revocation/general/require_email_confirmation` default `1`; `revocation/email/guest_access_link_ttl_hours` default `24`; captcha `recaptcha_frontend/type_for/revocation` (no default)
- Logic:
  - lookup finds the order by current store id + increment id + customer email (`Service/GuestOrderResolver.php`) and runs the validator chain
  - with email confirmation on: an access link email is sent and the same neutral success message is shown whether or not the order matched (no order enumeration); with it off: the confirmation page is rendered directly in the lookup response, or "No order found" is shown (RK-2268, one-step mode requested by a client)
  - token (`Service/GuestAccessTokenManager.php`): url-encoded JSON `{order_id, expires_at}` + `.` + HMAC-SHA256 signed with the deployment `crypt/key`; it is also put in the confirmation form, and `Confirm` checks it matches `order_id`
  - reCAPTCHA is validated by `Observer/ValidateRecaptcha.php` on `controller_action_predispatch_revocation_guest_lookup` (`etc/frontend/events.xml`); the widget is in `form.additional.info` of `revocation_guest_index.xml`
  - success handling is in `Service/GuestRevocationSuccessPageRenderer.php` and the direct page in `Service/GuestConfirmationPageRenderer.php`, both kept as separate services so projects can override them
- Gotchas:
  - the token is not one-time despite the admin comment: it can be reused until it expires, and it is not bound to a store
  - with `require_email_confirmation = 0` anyone knowing order number and email can revoke (stated in the field comment)
  - all guest controllers redirect logged-in customers to `sales/order/history`
  - changing `crypt/key` invalidates all sent links
  - `revocation_guest_lookup.xml` includes `revocation_order_summary`, which references `revocation.confirm`, but the block there is `revocation.guest.confirm`; the items/totals are therefore declared inline in that layout as well

### 4. Revocation processing and emails (MGS-5616, MOV-1167, RK-2490)

- Entry: `Model/RevokeProcessor.php`, preference for `Model/Processor/ProcessorInterface` (`etc/di.xml`); `processorList` items `send_admin_email_notification` (sortOrder 100) and `send_email_notification` (200), each with a `disabled` flag; mail in `Service/EmailNotificationSender.php`
- Config: `revocation/email/sender_identity` default `general`, `admin_notification_email` (comma-separated, empty = no admin mail), `customer_template`, `admin_template`, `guest_access_link_template`; `revocation/legal/legal_notice` (default English text)
- Logic:
  - processing only sends emails; the order state, status and comments are not changed and no revocation record is stored
  - every send is wrapped in try/catch and only logged, so a failed email still reports a successful revocation
  - `revocation_date` is the current store-scope time formatted medium without seconds; emails use the `sales_email_order_items` layout handle
- Gotchas:
  - `etc/config.xml` defaults `customer_template` = `revocation_email_customer_confirmation_template` and `admin_template` = `revocation_email_admin_notification_template`, but `etc/email_templates.xml` declares `revocation_email_customer_template` and `revocation_email_admin_template`; until a template is saved in the admin, these emails fail and are only logged
  - the `customer_template` field comment says the customer email is sent only after a manual admin confirmation, but `send_email_notification` sends it right on revocation; the bool returned by `sendCustomerConfirmation()` is not used in this package

## Dead code

- `view/adminhtml/layout/revocation_request_index.xml` and `view/adminhtml/ui_component/revocation_request_listing.xml`: no adminhtml route or controller, no data provider collection and no table exist (`entity_id`, `status`, `confirmed_at` columns); present since the first commit (MGS-5616). Checked `vendor/creativestyle` and `app/code`: no other package references the module. ACL `MageSuite_Revocation::revocation` is used only there

## Known inaccuracies

- commit `fix: [P2G-2960] Skip holded orders` cites a ticket about credit memo disposal fees; the commit messages of the RK-2443 branch also cite RK-2268, and RK-2443 is about a DotDigital email setting
- `templates/guest/form.phtml` docblock names `ViewModel\GuestRevocationForm`; the class is `ViewModel\GuestForm`
- `admin_notification_email` in `system.xml` has two `<comment>` nodes
- the tickets require the order to get a "revoked"/"cancelled" status and a withdrawal record in the admin; the module does neither (see feature 4)
- no `etc/changelog.xml`

## Tests

- `Test/Integration/Controller/Order/RevokeTest.php`: revoke page for owner, other customer and guest
- `Test/Integration/Controller/Guest/LookupTest.php`: form page, one-step vs email mode, no data leak, access link email, no email for unknown order or disabled module, validation of empty fields
- `vendor/bin/phing tests:integration -Dfolder=vendor/creativestyle/magesuite-revocation/Test/` (run as in `mgs-cli`)
- Not covered: `Guest/Access`, `Guest/Confirm`, `Order/Confirm`, token expiry and tampering, the validators, the processor chain and the customer/admin emails
