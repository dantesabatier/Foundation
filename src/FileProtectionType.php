<?php

declare(strict_types=1);

namespace Sabatier\Foundation;

/**
 * Values representing a file's protection level {@see FileAttributeKey::protectionKey}.
 */
final class FileProtectionType
{
    /** @var string The file is stored in an encrypted format at rest. */
    const string complete = "complete";
    /** @var string The file has no special protections associated with it. */
    const string none = "none";
}
