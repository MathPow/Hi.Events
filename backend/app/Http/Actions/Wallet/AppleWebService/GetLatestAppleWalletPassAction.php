<?php

declare(strict_types=1);

namespace HiEvents\Http\Actions\Wallet\AppleWebService;

use Carbon\Carbon;
use HiEvents\Exceptions\ResourceNotFoundException;
use HiEvents\Exceptions\WalletPassFailedException;
use HiEvents\Http\ResponseCodes;
use HiEvents\Services\Application\Handlers\Wallet\GetLatestAppleWalletPassHandler;
use HiEvents\Services\Infrastructure\Wallet\WalletConfig;
use Illuminate\Http\Request;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

/** The new version of the pass. */
class GetLatestAppleWalletPassAction extends BaseAppleWalletWebServiceAction
{
    public function __construct(
        WalletConfig $walletConfig,
        private readonly GetLatestAppleWalletPassHandler $handler,
        private readonly LoggerInterface $logger,
    )
    {
        parent::__construct($walletConfig);
    }

    public function __invoke(Request $request, string $passTypeIdentifier, string $serialNumber): SymfonyResponse
    {
        if (!$this->isPassAuthorized($request, $passTypeIdentifier, $serialNumber)) {
            return $this->noContentResponse(ResponseCodes::HTTP_UNAUTHORIZED);
        }

        try {
            $pass = $this->handler->handle($serialNumber, $this->ifModifiedSince($request));
        } catch (ResourceNotFoundException) {
            return $this->notFoundResponse();
        } catch (WalletPassFailedException $exception) {
            $this->logger->error($exception->getMessage(), ['serial_number' => $serialNumber]);

            return $this->noContentResponse(ResponseCodes::HTTP_SERVICE_UNAVAILABLE);
        }

        $response = $pass->file === null
            ? $this->noContentResponse(ResponseCodes::HTTP_NOT_MODIFIED)
            : $this->fileResponse($pass->file->content, $pass->file->mimeType, $pass->file->filename);

        return $response->setLastModified($pass->updatedAt);
    }

    private function ifModifiedSince(Request $request): ?Carbon
    {
        try {
            $date = $request->header('If-Modified-Since');

            return $date ? Carbon::parse($date) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
