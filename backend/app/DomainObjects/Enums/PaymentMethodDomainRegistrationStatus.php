<?php

namespace HiEvents\DomainObjects\Enums;

enum PaymentMethodDomainRegistrationStatus: string
{
    case CREATED = 'created';
    case VALIDATED = 'validated';
    case ALREADY_ACTIVE = 'already_active';
    case SKIPPED = 'skipped';
    case FAILED = 'failed';
}
