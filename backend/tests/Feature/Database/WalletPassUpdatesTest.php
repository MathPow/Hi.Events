<?php

namespace Tests\Feature\Database;

use HiEvents\Services\Domain\Wallet\WalletPassUpdateService;
use HiEvents\Services\Infrastructure\Wallet\WalletConfig;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Tests\Unit\Services\Infrastructure\Wallet\WalletTestData;

/**
 * The whole life of a pass in an iPhone: it registers, the event changes, Apple is told, the iPhone
 * asks what changed and gets the new pass.
 */
class WalletPassUpdatesTest extends TestCase
{
    use DatabaseTransactions;
    use WalletTestData;

    private const BASE = '/public/wallet/apple/v1';
    private const PASS_TYPE = 'pass.test.dehors';
    private const SERIAL = 'A-WALLET1';
    private const DEVICE = 'device-1';

    private string $pushToken;
    private int $eventId;
    private int $attendeeId;

    protected function setUp(): void
    {
        parent::setUp();

        [$certificatePem, $keyPem] = $this->selfSignedPem();
        config([
            'app.frontend_url' => 'https://billets.example.com',
            'services.apple_wallet' => [
                'pass_type_identifier' => self::PASS_TYPE,
                'team_identifier' => 'TEAM123456',
                'certificate' => base64_encode($certificatePem . $keyPem),
                'certificate_password' => '',
            ],
        ]);
        $this->pushToken = str_repeat('ab12', 16);
        $this->createTicket();
        Http::preventStrayRequests();
    }

    public function testThePassFollowsItsEvent(): void
    {
        Http::fake(['api.push.apple.com/*' => Http::response('', 200)]);
        $this->register()->assertStatus(201);
        $this->register()->assertStatus(200);

        $this->refresh();
        Http::assertNothingSent();

        $this->travel(5)->minutes();
        DB::table('events')->where('id', $this->eventId)->update(['start_date' => now()->addDays(31)->setTime(15, 30)]);
        $this->refresh();
        $this->refresh();

        Http::assertSentCount(1);
        Http::assertSent(fn(Request $request) => $request->url() === 'https://api.push.apple.com/3/device/' . $this->pushToken
            && $request->hasHeader('apns-topic', self::PASS_TYPE)
            && $request->body() === '{}');

        $list = $this->get($this->listUrl())->assertOk();
        $this->assertSame([self::SERIAL], $list->json('serialNumbers'));
        $this->get($this->listUrl() . '?passesUpdatedSince=' . ($list->json('lastUpdated') + 1))->assertNoContent();

        $response = $this->get(self::BASE . '/passes/' . self::PASS_TYPE . '/' . self::SERIAL, $this->authorization())->assertOk();
        $pass = json_decode($this->unzip($response->getContent())['pass.json'], true);
        $this->assertSame(self::SERIAL, $pass['serialNumber']);
        $this->assertSame('https://billets.example.com/api/public/wallet/apple', $pass['webServiceURL']);
        $this->assertSame($this->token(), $pass['authenticationToken']);
        $this->assertArrayNotHasKey('voided', $pass);

        $this->get(self::BASE . '/passes/' . self::PASS_TYPE . '/' . self::SERIAL, [
            ...$this->authorization(),
            'If-Modified-Since' => $response->headers->get('Last-Modified'),
        ])->assertStatus(304);
    }

    public function testACancelledTicketIsVoided(): void
    {
        Http::fake(['api.push.apple.com/*' => Http::response('', 200)]);
        $this->register();
        DB::table('attendees')->where('id', $this->attendeeId)->update(['status' => 'CANCELLED']);

        $this->refresh();

        Http::assertSentCount(1);
        $this->assertTrue($this->currentPass()['voided']);
    }

    public function testATransferredTicketIsVoidedWithoutTheNewHolder(): void
    {
        Http::fake(['api.push.apple.com/*' => Http::response('', 200)]);
        $this->register();
        DB::table('attendees')->where('id', $this->attendeeId)->update(['public_id' => 'A-NEWHOLDER', 'first_name' => 'Zoé']);

        $this->refresh();

        $pass = $this->currentPass();
        $this->assertTrue($pass['voided']);
        $this->assertSame(self::SERIAL, $pass['barcodes'][0]['message']);
        $this->assertStringNotContainsString('Zoé', json_encode($pass, JSON_UNESCAPED_UNICODE));
        $this->assertStringNotContainsString('A-NEWHOLDER', json_encode($pass));
    }

    public function testAnIphoneThatIsGoneIsForgotten(): void
    {
        Http::fake(['api.push.apple.com/*' => Http::response(['reason' => 'Unregistered'], 410)]);
        $this->register();
        DB::table('events')->where('id', $this->eventId)->update(['title' => 'Nouveau titre']);

        $this->refresh();

        $this->assertSame(0, DB::table('wallet_pass_devices')->where('push_token', $this->pushToken)->count());
    }

    public function testARemovedPassIsNoLongerTold(): void
    {
        $this->register();
        $this->delete($this->registrationUrl(), [], $this->authorization())->assertOk();
        DB::table('events')->where('id', $this->eventId)->update(['title' => 'Nouveau titre']);

        $this->refresh();

        $this->get($this->listUrl())->assertNoContent();
    }

    public function testAnEventThatIsOverIsLeftAlone(): void
    {
        $this->register();
        DB::table('events')->where('id', $this->eventId)->update([
            'title' => 'Nouveau titre', 'start_date' => now()->subDays(5), 'end_date' => now()->subDays(4),
        ]);

        $this->refresh();
        $this->addToAssertionCount(1);
    }

    public function testOnlyThePassItselfCanAsk(): void
    {
        $this->postJson($this->registrationUrl(), ['pushToken' => $this->pushToken])->assertUnauthorized();
        $this->postJson($this->registrationUrl(), ['pushToken' => $this->pushToken], ['Authorization' => 'ApplePass wrong'])->assertUnauthorized();
        $this->get(self::BASE . '/passes/' . self::PASS_TYPE . '/' . self::SERIAL)->assertUnauthorized();
        $this->delete($this->registrationUrl())->assertUnauthorized();
        $this->postJson($this->registrationUrl(), ['pushToken' => '../x'], $this->authorization())->assertStatus(400);
        $this->postJson(self::BASE . '/log', ['logs' => ['hello', ['x']]])->assertOk();
        $this->assertSame(0, DB::table('wallet_passes')->where('serial_number', self::SERIAL)->count());
    }

    private function refresh(): void
    {
        app(WalletPassUpdateService::class)->refresh(200);
    }

    private function currentPass(): array
    {
        $response = $this->get(self::BASE . '/passes/' . self::PASS_TYPE . '/' . self::SERIAL, $this->authorization())->assertOk();

        return json_decode($this->unzip($response->getContent())['pass.json'], true);
    }

    private function register()
    {
        return $this->postJson($this->registrationUrl(), ['pushToken' => $this->pushToken], $this->authorization());
    }

    private function registrationUrl(): string
    {
        return $this->listUrl() . '/' . self::SERIAL;
    }

    private function listUrl(): string
    {
        return self::BASE . '/devices/' . self::DEVICE . '/registrations/' . self::PASS_TYPE;
    }

    private function token(): string
    {
        return app(WalletConfig::class)->appleAuthenticationToken(self::SERIAL);
    }

    private function authorization(): array
    {
        return ['Authorization' => 'ApplePass ' . $this->token()];
    }

    private function createTicket(): void
    {
        $now = Carbon::now();
        $dates = ['created_at' => $now, 'updated_at' => $now];
        $accountId = DB::table('accounts')->insertGetId(['name' => 'Wallet', 'email' => 'wallet@example.com', 'short_id' => 'acc_wallet', ...$dates]);
        $userId = DB::table('users')->insertGetId(['email' => 'wallet-' . uniqid() . '@example.com', 'password' => 'x', 'first_name' => 'Wallet', 'timezone' => 'America/Toronto', ...$dates]);
        $organizerId = DB::table('organizers')->insertGetId(['account_id' => $accountId, 'name' => 'Boréal', 'email' => 'wallet@example.com', 'timezone' => 'America/Toronto', ...$dates]);
        $this->eventId = DB::table('events')->insertGetId([
            'title' => 'Backyard Boréal', 'account_id' => $accountId, 'user_id' => $userId, 'organizer_id' => $organizerId, 'short_id' => 'e_wallet',
            'start_date' => now()->addDays(30), 'timezone' => 'America/Toronto', 'status' => 'LIVE', 'currency' => 'CAD', ...$dates,
        ]);
        DB::table('event_settings')->insert(['event_id' => $this->eventId, ...$dates]);
        $orderId = DB::table('orders')->insertGetId(['short_id' => 'o_wallet', 'event_id' => $this->eventId, 'currency' => 'CAD', 'status' => 'COMPLETED', 'public_id' => 'O-WALLET', 'locale' => 'fr', ...$dates]);
        $productId = DB::table('products')->insertGetId(['title' => 'Admission', 'event_id' => $this->eventId, 'order' => 1, ...$dates]);
        $priceId = DB::table('product_prices')->insertGetId(['product_id' => $productId, 'price' => 10, ...$dates]);
        $this->attendeeId = DB::table('attendees')->insertGetId([
            'short_id' => 'a_wallet', 'email' => 'lea@example.com', 'first_name' => 'Léa', 'last_name' => 'Tremblay', 'order_id' => $orderId,
            'product_id' => $productId, 'event_id' => $this->eventId, 'public_id' => self::SERIAL, 'status' => 'ACTIVE', 'product_price_id' => $priceId, ...$dates,
        ]);
    }
}
