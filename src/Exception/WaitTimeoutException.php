<?php

declare(strict_types=1);

namespace StreamFarm\Exception;

/** A waiting helper ran out of time (`streams->waitUntilLive`). */
class WaitTimeoutException extends \RuntimeException implements StreamFarmException {}
