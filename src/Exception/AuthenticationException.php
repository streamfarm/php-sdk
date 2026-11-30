<?php

declare(strict_types=1);

namespace StreamFarm\Exception;

/** 401: no key, or it is wrong, revoked or expired. */
class AuthenticationException extends ApiException {}
