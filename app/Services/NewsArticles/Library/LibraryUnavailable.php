<?php

namespace App\Services\NewsArticles\Library;

use RuntimeException;

/**
 * There is no usable active release: nothing has been built yet, or the
 * pointer or the release it names is damaged. Readers see a plain
 * "unavailable" page; the reason goes to the log for the operator.
 */
final class LibraryUnavailable extends RuntimeException
{
}
