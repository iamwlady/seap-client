<?php
declare(strict_types=1);

namespace Lvw\Seap;

/** HTTP error, non-JSON answer or rate limiting from SEAP. getCode() = HTTP status. */
final class SeapException extends \RuntimeException {}
