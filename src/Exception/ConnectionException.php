<?php

declare(strict_types=1);

namespace StreamFarm\Exception;

/** No answer: DNS, TLS, the connection dropped. getPrevious() holds the HTTP client's exception. */
class ConnectionException extends \RuntimeException implements StreamFarmException {}
