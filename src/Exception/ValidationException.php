<?php

declare(strict_types=1);

namespace StreamFarm\Exception;

/** 400 and 422: the request was refused as it is (`bad_request`, `ad_incomplete`, `not_supported`, …). */
class ValidationException extends ApiException {}
