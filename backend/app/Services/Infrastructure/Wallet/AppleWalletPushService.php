<?php

declare(strict_types=1);

namespace HiEvents\Services\Infrastructure\Wallet;

use HiEvents\Exceptions\WalletPassFailedException;
use Illuminate\Http\Client\Factory as HttpClient;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Psr\Log\LoggerInterface;

/**
 * Tells iPhones that a pass changed (Apple Push Notification service, with the certificate of the
 * pass type). The message is empty: the iPhone then asks for the new pass itself.
 */
class AppleWalletPushService
{
    private const URL = 'https://api.push.apple.com/3/device/';
    private const CONCURRENCY = 50;
    private const DEAD_TOKEN_REASONS = ['BadDeviceToken', 'Unregistered', 'DeviceTokenNotForTopic'];

    public function __construct(
        private readonly WalletConfig    $config,
        private readonly HttpClient      $http,
        private readonly LoggerInterface $logger,
    )
    {
    }

    /**
     * @param string[] $pushTokens
     * @return string[] the tokens that no longer exist (the pass was removed, the iPhone erased)
     * @throws WalletPassFailedException
     */
    public function notify(array $pushTokens): array
    {
        $pushTokens = array_values(array_unique($pushTokens));
        if ($pushTokens === []) {
            return [];
        }

        $credentials = $this->config->appleSigningCredentials();
        $certificatePath = (string)tempnam(sys_get_temp_dir(), 'wallet');

        try {
            file_put_contents($certificatePath, $credentials->certificate . "\n" . $credentials->privateKey);

            $dead = [];
            foreach (array_chunk($pushTokens, self::CONCURRENCY) as $chunk) {
                array_push($dead, ...$this->notifyChunk($chunk, $certificatePath));
            }

            return $dead;
        } finally {
            @unlink($certificatePath);
        }
    }

    /**
     * @param string[] $pushTokens
     * @return string[]
     */
    private function notifyChunk(array $pushTokens, string $certificatePath): array
    {
        $responses = $this->http->pool(fn(Pool $pool) => array_map(
            fn(string $token) => $pool->as($token)
                ->withOptions(['version' => 2.0, 'cert' => $certificatePath, 'ssl_key' => $certificatePath])
                ->withHeaders(['apns-topic' => $this->config->applePassTypeIdentifier()])
                ->timeout(10)
                ->withBody('{}', 'application/json')
                ->post(self::URL . $token),
            $pushTokens,
        ));

        $dead = [];
        foreach ($responses as $token => $response) {
            if (!$response instanceof Response) {
                $this->logger->warning('Apple Wallet: an iPhone could not be told of a change', ['error' => $response->getMessage()]);
                continue;
            }
            if ($response->successful()) {
                continue;
            }
            if ($response->status() === 410 || in_array($response->json('reason'), self::DEAD_TOKEN_REASONS, true)) {
                $dead[] = (string)$token;
                continue;
            }
            $this->logger->warning('Apple Wallet: Apple refused a push', [
                'status' => $response->status(),
                'reason' => $response->json('reason'),
            ]);
        }

        return $dead;
    }
}
