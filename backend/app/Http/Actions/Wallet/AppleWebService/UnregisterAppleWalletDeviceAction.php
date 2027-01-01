<?php

declare(strict_types=1);

namespace HiEvents\Http\Actions\Wallet\AppleWebService;

use HiEvents\Http\ResponseCodes;
use HiEvents\Services\Application\Handlers\Wallet\UnregisterAppleWalletDeviceHandler;
use HiEvents\Services\Infrastructure\Wallet\WalletConfig;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/** The pass was removed from the iPhone. */
class UnregisterAppleWalletDeviceAction extends BaseAppleWalletWebServiceAction
{
    public function __construct(
        WalletConfig $walletConfig,
        private readonly UnregisterAppleWalletDeviceHandler $handler,
    )
    {
        parent::__construct($walletConfig);
    }

    public function __invoke(Request $request, string $deviceLibraryIdentifier, string $passTypeIdentifier, string $serialNumber): SymfonyResponse
    {
        if (!$this->isPassAuthorized($request, $passTypeIdentifier, $serialNumber)) {
            return $this->noContentResponse(ResponseCodes::HTTP_UNAUTHORIZED);
        }

        $this->handler->handle($serialNumber, $deviceLibraryIdentifier);

        return $this->noContentResponse(ResponseCodes::HTTP_OK);
    }
}
