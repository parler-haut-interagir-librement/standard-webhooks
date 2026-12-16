<?php

declare(strict_types=1);

namespace Phil\StandardWebhooks;

/**
 * A delivery whose signature and timestamp verified. Only this, never the raw request, is handed to the
 * code that processes the event.
 *
 * The receiver accepts a signature under any of its trusted keys: when several senders share a receiver,
 * `isSignedByAnyOf()` tells whether the delivery was signed by the keys of the one its payload names.
 */
final readonly class VerifiedWebhook
{
    public function __construct(
        public WebhookId $id,
        public WebhookTimestamp $timestamp,
        public string $rawBody,
        public ?SignatureList $signatures = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return Envelope::fromJson($this->rawBody);
    }

    /**
     * Whether one of its signatures verifies under one of these keys; never, without the signatures it was received
     * with.
     *
     * @param iterable<VerificationKey> $keys
     */
    public function isSignedByAnyOf(iterable $keys, Verifier $verifier = new Verifier()): bool
    {
        if (!$this->signatures instanceof SignatureList) {
            return false;
        }

        return $verifier->signatureVerifies(new WebhookHeaders($this->id, $this->timestamp, $this->signatures), $this->rawBody, $keys);
    }
}
