<?php

namespace Tests\Unit\Services\Infrastructure\Wallet;

use HiEvents\DomainObjects\ImageDomainObject;
use HiEvents\Services\Infrastructure\Wallet\WalletImageService;
use Illuminate\Support\Facades\Storage;
use Imagick;
use ImagickPixel;
use Tests\TestCase;

class WalletImageServiceTest extends TestCase
{
    public function testASquareLogoIsCutInACircle(): void
    {
        Storage::fake('public');
        $logo = new Imagick();
        $logo->newImage(400, 400, new ImagickPixel('#000000'), 'png');
        Storage::disk('public')->put('logo.png', $logo->getImageBlob());
        $image = (new ImageDomainObject())->setId(1)->setPath('logo.png')->setDisk('public');

        $round = new Imagick();
        $round->readImageBlob(app(WalletImageService::class)->roughCircle($image, 150));

        $this->assertSame([150, 150], [$round->getImageWidth(), $round->getImageHeight()]);
        $alpha = fn(int $x, int $y) => $round->getImagePixelColor($x, $y)->getColorValue(Imagick::COLOR_ALPHA);
        $this->assertEqualsWithDelta(0, $alpha(3, 3), 0.01);
        $this->assertEqualsWithDelta(0, $alpha(146, 146), 0.01);
        $this->assertEqualsWithDelta(1, $alpha(75, 75), 0.01);
        $this->assertEqualsWithDelta(1, $alpha(75, 8), 0.01);
    }
}
