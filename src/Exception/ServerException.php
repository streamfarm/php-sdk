<?php

declare(strict_types=1);

namespace StreamFarm\Exception;

/** 5xx: the API, the region's media server, the studio's room server or a platform failed. */
class ServerException extends ApiException {}
