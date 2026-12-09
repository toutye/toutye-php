<?php

declare(strict_types=1);

namespace Toutye;

/** A webhook delivery whose signature or timestamp does not check out. */
class SignatureError extends ToutyeError
{
}
