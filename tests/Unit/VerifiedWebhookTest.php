<?php

declare(strict_types=1);

namespace Phil\StandardWebhooks\Tests\Unit;

use DateTimeImmutable;
use Phil\StandardWebhooks\Ed25519SecretKey;
use Phil\StandardWebhooks\HmacSecret;
use Phil\StandardWebhooks\Signer;
use Phil\StandardWebhooks\Tolerance;
use Phil\StandardWebhooks\VerifiedWebhook;
use Phil\StandardWebhooks\Verifier;
use Phil\StandardWebhooks\WebhookId;
use Phil\StandardWebhooks\WebhookTimestamp;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(VerifiedWebhook::class)]
#[CoversClass(Verifier::class)]
final class VerifiedWebhookTest extends TestCase
{
    private const string BODY = '{"type":"notification.created","data":{"origin":"events"}}';

    /**
     * A receiver that trusts two senders accepts the delivery of either: only the keys of the one its payload names
     * tell which signed it.
     */
    public function testAVerifiedDeliveryTellsWhichKeysSignedIt(): void
    {
        $events = Ed25519SecretKey::generate();
        $shop = HmacSecret::generate();
        $now = new DateTimeImmutable('@1793448000');
        $headers = new Signer()->sign(WebhookId::fromString('msg_1'), WebhookTimestamp::fromDateTime($now), self::BODY, $shop);

        $verified = new Verifier()->verify($headers, self::BODY, [$events->publicKey(), $shop], Tolerance::ofSeconds(300), $now);

        self::assertSame($headers->signatures, $verified->signatures);
        self::assertTrue($verified->isSignedByAnyOf([$shop]));
        self::assertTrue($verified->isSignedByAnyOf([$events->publicKey(), $shop]));
        self::assertFalse($verified->isSignedByAnyOf([$events->publicKey()]));
        self::assertFalse($verified->isSignedByAnyOf([HmacSecret::generate()]));
        self::assertFalse($verified->isSignedByAnyOf([]));
    }

    public function testWithoutItsSignaturesADeliveryIsSignedByNoKey(): void
    {
        $secret = HmacSecret::generate();

        self::assertFalse(new VerifiedWebhook(WebhookId::fromString('msg_1'), WebhookTimestamp::fromHeader('1793448000'), self::BODY)->isSignedByAnyOf([$secret]));
    }
}
