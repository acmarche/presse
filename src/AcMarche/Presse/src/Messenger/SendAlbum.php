<?php

namespace AcMarche\Presse\Messenger;

/**
 * Dispatched when a press review album must be notified by mail.
 */
final class SendAlbum
{
    public function __construct(public readonly int $albumId) {}
}
