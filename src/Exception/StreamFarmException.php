<?php

declare(strict_types=1);

namespace StreamFarm\Exception;

/**
 * What the SDK throws: catch it for everything at once.
 *
 * - ApiException and its subclasses: the API answered with an error;
 * - ConnectionException, TimeoutException: no answer came;
 * - UnexpectedResponseException: an answer the SDK can't read;
 * - InvalidArgumentException: the SDK was called wrong (no key, an empty id);
 * - WaitTimeoutException: a waiting helper gave up.
 */
interface StreamFarmException extends \Throwable {}
