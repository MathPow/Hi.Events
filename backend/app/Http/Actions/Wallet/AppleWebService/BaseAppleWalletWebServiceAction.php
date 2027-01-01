<?php

declare(strict_types=1);

namespace HiEvents\Http\Actions\Wallet\AppleWebService;

use HiEvents\Http\Actions\BaseAction;
use HiEvents\Services\Infrastructure\Wallet\WalletConfig;
use Illuminate\Http\Request;

/**
 * What iPhones call to keep a pass up to date. The addresses, the methods and the status codes are
 * Apple's (« Adding a Web Service to Update Passes »).
 */
abstract class BaseAppleWalletWebServiceAction extends BaseAction
{
    private const AUTHORIZATION_SCHEME = 'ApplePass ';

    public function __construct(
        protected readonly WalletConfig $walletConfig,
    )
    {
    }

    /** The token is written in the pass: only a phone that has the ticket can ask about it. */
    protected function isPassAuthorized(Request $request, string $passTypeIdentifier, string $serialNumber): bool
    {
        $authorization = (string)$request->header('Authorization');

        return $this->isPassType($passTypeIdentifier)
            && str_starts_with($authorization, self::AUTHORIZATION_SCHEME)
            && hash_equals(
                $this->walletConfig->appleAuthenticationToken($serialNumber),
                trim(substr($authorization, strlen(self::AUTHORIZATION_SCHEME))),
            );
    }

    protected function isPassType(string $passTypeIdentifier): bool
    {
        return $this->walletConfig->isAppleEnabled()
            && $passTypeIdentifier === $this->walletConfig->applePassTypeIdentifier();
    }
}
