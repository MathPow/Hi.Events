<?php

declare(strict_types=1);

namespace HiEvents\Http\Actions\Wallet\AppleWebService;

use HiEvents\Http\ResponseCodes;
use HiEvents\Services\Application\Handlers\Wallet\GetUpdatedAppleWalletPassesHandler;
use HiEvents\Services\Infrastructure\Wallet\WalletConfig;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/** Which passes of the iPhone changed since it last asked. */
class GetUpdatedAppleWalletPassesAction extends BaseAppleWalletWebServiceAction
{
    public function __construct(
        WalletConfig $walletConfig,
        private readonly GetUpdatedAppleWalletPassesHandler $handler,
    )
    {
        parent::__construct($walletConfig);
    }

    public function __invoke(Request $request, string $deviceLibraryIdentifier, string $passTypeIdentifier): SymfonyResponse
    {
        if (!$this->isPassType($passTypeIdentifier)) {
            return $this->notFoundResponse();
        }

        $since = $request->query('passesUpdatedSince');
        $updated = $this->handler->handle(
            $deviceLibraryIdentifier,
            is_string($since) && preg_match('/^\d{1,11}$/', $since) ? (int)$since : null,
        );

        return $updated === null
            ? $this->noContentResponse()
            : $this->jsonResponse(['serialNumbers' => $updated->serialNumbers, 'lastUpdated' => $updated->lastUpdated]);
    }
}
