<?php

namespace AmjadIqbal\FilamentDocumentSigning\Exceptions;

use RuntimeException;

/**
 * The stored original no longer matches the SHA-256 recorded when it was sent.
 */
class DocumentChanged extends RuntimeException {}
