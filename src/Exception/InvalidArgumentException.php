<?php

declare(strict_types=1);

namespace StreamFarm\Exception;

/** The SDK was called wrong: no key, an empty id, an unknown option. */
class InvalidArgumentException extends \InvalidArgumentException implements StreamFarmException {}
