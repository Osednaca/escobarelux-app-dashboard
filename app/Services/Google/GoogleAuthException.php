<?php

namespace App\Services\Google;

use RuntimeException;

/** Messages never include key material, tokens or provider response bodies. */
final class GoogleAuthException extends RuntimeException {}
