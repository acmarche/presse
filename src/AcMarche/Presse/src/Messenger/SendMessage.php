<?php

namespace AcMarche\Presse\Messenger;

/**
 * Dispatched when a press message must be sent by mail.
 */
final class SendMessage
{
    public function __construct(public readonly int $messageId) {}
}
