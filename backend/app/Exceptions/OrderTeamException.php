<?php

namespace HiEvents\Exceptions;

/** A team chosen at checkout can't be made: the message says why, for the ticket at that index. */
class OrderTeamException extends TeamMembershipException
{
    public function __construct(string $message, public readonly int $productIndex)
    {
        parent::__construct($message);
    }
}
