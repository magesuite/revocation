<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Service;

class GuestTokenOrderResolver
{
    public function __construct(
        protected \MageSuite\Revocation\Service\GuestAccessTokenManager $accessTokenManager,
        protected \Magento\Sales\Api\OrderRepositoryInterface $orderRepository
    ) {}

    public function resolve(string $accessToken, ?int $expectedOrderId = null): ?\Magento\Sales\Api\Data\OrderInterface
    {
        $payload = $this->accessTokenManager->validate($accessToken);

        if (empty($payload) || ($expectedOrderId !== null && (int)$payload['order_id'] !== $expectedOrderId)) {
            return null;
        }

        try {
            return $this->orderRepository->get((int)$payload['order_id']);
        } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
            return null;
        }
    }
}
