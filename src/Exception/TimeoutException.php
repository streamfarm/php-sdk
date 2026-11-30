<?php

declare(strict_types=1);

namespace StreamFarm\Exception;

/** No answer within the HTTP client's timeout. */
class TimeoutException extends ConnectionException {}
