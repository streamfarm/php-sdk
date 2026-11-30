<?php

declare(strict_types=1);

namespace StreamFarm\Exception;

/** 403: the key lacks a scope (`insufficient_scope`), may not make streams (`forbidden`), or the tariff doesn't allow it (`plan_limit`). */
class PermissionException extends ApiException {}
