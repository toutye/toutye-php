<?php

declare(strict_types=1);

namespace Toutye;

/** 400 or 422: the request is not valid, or was refused after checking. */
class ValidationError extends ToutyeError
{
}
