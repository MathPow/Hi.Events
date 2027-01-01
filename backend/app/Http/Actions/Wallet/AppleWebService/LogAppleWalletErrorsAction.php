<?php

declare(strict_types=1);

namespace HiEvents\Http\Actions\Wallet\AppleWebService;

use HiEvents\Http\Actions\BaseAction;
use HiEvents\Http\ResponseCodes;
use Illuminate\Http\Request;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/** What went wrong on an iPhone while it updated a pass: the only trace of it. */
class LogAppleWalletErrorsAction extends BaseAction
{
    private const MAX_MESSAGES = 10;
    private const MAX_LENGTH = 500;

    public function __construct(
        private readonly LoggerInterface $logger,
    )
    {
    }

    public function __invoke(Request $request): SymfonyResponse
    {
        $messages = array_filter((array)$request->input('logs', []), 'is_string');
        foreach (array_slice($messages, 0, self::MAX_MESSAGES) as $message) {
            $this->logger->warning('Apple Wallet, from an iPhone: ' . mb_substr($message, 0, self::MAX_LENGTH));
        }

        return $this->noContentResponse(ResponseCodes::HTTP_OK);
    }
}
