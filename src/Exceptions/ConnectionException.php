<?php

namespace Gifty\Client\Exceptions;

/**
 * Thrown when no complete response was received, for example after a timeout.
 * The API may or may not have processed the request. The code is the cURL error number.
 */
final class ConnectionException extends ApiException
{
}
