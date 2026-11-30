<?php

declare(strict_types=1);

namespace StreamFarm\Exception;

/** 409: the state doesn't allow it now (`stream_not_live`, `connection_required`, `ad_on_air`, …). */
class ConflictException extends ApiException {}
