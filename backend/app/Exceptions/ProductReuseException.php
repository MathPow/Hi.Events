<?php

namespace HiEvents\Exceptions;

use Exception;

/** A past product that cannot be added again; the message is for the organizer. */
class ProductReuseException extends Exception
{
}
