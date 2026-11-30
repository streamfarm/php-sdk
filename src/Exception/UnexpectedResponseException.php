<?php

declare(strict_types=1);

namespace StreamFarm\Exception;

/** An answer the SDK can't read: not JSON, or without a field it must have. */
class UnexpectedResponseException extends \UnexpectedValueException implements StreamFarmException {}
