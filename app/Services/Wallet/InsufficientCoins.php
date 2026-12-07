<?php

namespace App\Services\Wallet;

use RuntimeException;

/** A payment would take the balance below zero. */
class InsufficientCoins extends RuntimeException {}
