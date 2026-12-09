<?php

declare(strict_types=1);

namespace Toutye;

/** 401: no API key, or a key that is not valid. */
class AuthenticationError extends ToutyeError
{
}
