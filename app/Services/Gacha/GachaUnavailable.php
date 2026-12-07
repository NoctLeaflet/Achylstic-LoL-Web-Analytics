<?php

namespace App\Services\Gacha;

use RuntimeException;

/** Data Dragon could not give any icon or banner, so a pull is refused before any coin is taken. */
final class GachaUnavailable extends RuntimeException {}
