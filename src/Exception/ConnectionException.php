<?php

declare(strict_types=1);

namespace StreamFarm\Exception;

/** No answer: DNS, TLS, the connection dropped. getPrevious() says which exception of the HTTP client, by class and message. */
class ConnectionException extends \RuntimeException implements StreamFarmException {}
