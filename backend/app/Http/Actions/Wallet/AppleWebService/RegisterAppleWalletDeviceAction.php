<?php

declare(strict_types=1);

namespace HiEvents\Http\Actions\Wallet\AppleWebService;

use HiEvents\Exceptions\ResourceNotFoundException;
use HiEvents\Http\ResponseCodes;
use HiEvents\Services\Application\Handlers\Wallet\RegisterAppleWalletDeviceHandler;
use HiEvents\Services\Infrastructure\Wallet\WalletConfig;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/** An iPhone added the pass. */
class RegisterAppleWalletDeviceAction extends BaseAppleWalletWebServiceAction
{
    public function __construct(
        WalletConfig $walletConfig,
        private readonly RegisterAppleWalletDeviceHandler $handler,
    )
    {
        parent::__construct($walletConfig);
    }

    public function __invoke(Request $request, string $deviceLibraryIdentifier, string $passTypeIdentifier, string $serialNumber): SymfonyResponse
    {
        if (!$this->isPassAuthorized($request, $passTypeIdentifier, $serialNumber)) {
            return $this->noContentResponse(ResponseCodes::HTTP_UNAUTHORIZED);
        }

        $pushToken = $request->input('pushToken');
        if (!is_string($pushToken) || !preg_match('/^[0-9a-f]{32,255}$/i', $pushToken) || strlen($deviceLibraryIdentifier) > 255) {
            return $this->noContentResponse(ResponseCodes::HTTP_BAD_REQUEST);
        }

        try {
            $isNew = $this->handler->handle($serialNumber, $deviceLibraryIdentifier, $pushToken);
        } catch (ResourceNotFoundException) {
            return $this->notFoundResponse();
        }

        return $this->noContentResponse($isNew ? ResponseCodes::HTTP_CREATED : ResponseCodes::HTTP_OK);
    }
}
