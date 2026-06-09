<?php

declare(strict_types=1);

namespace MageSuite\Revocation\Service;

class GuestAccessTokenManager
{
    public function __construct(
        protected \Magento\Framework\Url\EncoderInterface $urlEncoder,
        protected \Magento\Framework\Url\DecoderInterface $urlDecoder,
        protected \Magento\Framework\Serialize\Serializer\Json $jsonSerializer,
        protected \MageSuite\Revocation\Helper\Configuration $configuration
    ) {}

    public function create(int $orderId, ?int $storeId = null): string
    {
        $ttlSeconds = $this->configuration->getGuestAccessLinkTtlHours($storeId) * 3600;
        $payload = [
            'order_id' => $orderId,
            'expires_at' => time() + $ttlSeconds,
        ];
        $encodedPayload = $this->urlEncoder->encode($this->jsonSerializer->serialize($payload));
        $signature = $this->sign($encodedPayload);

        return $encodedPayload . '.' . $signature;
    }

    public function validate(string $token): ?array
    {
        if (empty($token)) {
            return null;
        }

        $parts = explode('.', $token, 2);

        if (count($parts) !== 2) {
            return null;
        }

        [$encodedPayload, $signature] = $parts;

        $expectedSignature = $this->sign($encodedPayload);

        if (!hash_equals($expectedSignature, $signature)) {
            return null;
        }

        try {
            $decoded = $this->urlDecoder->decode($encodedPayload);
            $payload = $this->jsonSerializer->unserialize($decoded);
        } catch (\InvalidArgumentException $e) {
            return null;
        }

        if (!is_array($payload) || !isset($payload['order_id'], $payload['expires_at'])) {
            return null;
        }

        if ((int)$payload['expires_at'] < time()) {
            return null;
        }

        return $payload;
    }

    protected function sign(string $value): string
    {
        return $this->configuration->signValue($value);
    }
}
