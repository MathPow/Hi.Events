<?php

namespace HiEvents\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/** Une fonctionnalite en essai que le compte n'a pas (encore) recue. */
class AccountFeatureNotEnabledException extends Exception
{
    public function render(): JsonResponse
    {
        return new JsonResponse(['message' => $this->getMessage()], Response::HTTP_FORBIDDEN);
    }
}
