<?php

namespace App\Publishing;

use RuntimeException;

class PublishException extends RuntimeException
{
    private function __construct(
        string $message,
        public readonly bool $retryable,
        public readonly ?int $retryAfterMinutes = null,
        public readonly bool $channelBroken = false,
        public readonly bool $restartUpload = false,
    ) {
        parent::__construct($message);
    }

    /** Temporary trouble: try again later, with the usual back-off unless a delay is given. */
    public static function retry(string $message, ?int $afterMinutes = null): self
    {
        return new self($message, true, $afterMinutes);
    }

    /** The upload session is gone and nothing was published, so a new one can start. */
    public static function restart(string $message): self
    {
        return new self($message, true, restartUpload: true);
    }

    /**
     * Retrying by itself cannot succeed. With $discardUpload, a manual retry starts from a
     * fresh upload instead of continuing the old one.
     */
    public static function fail(string $message, bool $discardUpload = false): self
    {
        return new self($message, false, restartUpload: $discardUpload);
    }

    /** The channel's permission is gone and the owner has to connect it again. */
    public static function reconnect(string $message): self
    {
        return new self($message, false, channelBroken: true);
    }
}
