<?php

declare(strict_types=1);

namespace HiEvents\Services\Infrastructure\Wallet;

use HiEvents\Services\Domain\Wallet\DTO\WalletEventDTO;
use Imagick;
use ImagickDraw;
use ImagickPixel;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The band of the Apple pass, drawn like the platform's tickets: a hand-cut ticket in the accent
 * color with a mountain ridge of the event's own, the title in FatFrank, and the cover as the stub past the perforation.
 * Null when the title cannot be written in FatFrank: the pass then keeps Wallet's own layout.
 */
class WalletStripService
{
    private const WIDTH = 375;

    private const HEIGHT = 98;

    private const SCALE = 3;

    private const LEFT = 12;

    private const RIGHT = 363;

    private const TOP = 3;

    private const BOTTOM = 95;

    private const CORNER = 15;

    private const NOTCH = 9;

    private const STUB = 250;

    private const PADDING = 18;

    private const MAX_FONT_SIZE = 32;

    private const MIN_FONT_SIZE = 15;

    private const LINE_HEIGHT = 1.04;

    private const FATFRANK_TEXT = '/^[ !-$&-?A-Z\[\]_a-z|À-ÂÄ-ÏÑ-ÖØ-Ýßà-âä-ïñ-öø-ýÿŒœŸ–—]+$/u';

    private const REPLACED = ['’' => "'", '‘' => "'", '“' => '"', '”' => '"', '«' => '"', '»' => '"', '…' => '...', '·' => '-', '•' => '-'];

    public function __construct(
        private readonly WalletImageService $images,
        private readonly LoggerInterface $logger,
    ) {}

    /** @return array<int, string>|null scale => PNG */
    public function render(WalletEventDTO $event): ?array
    {
        $title = $this->drawableTitle($event->title);
        if ($title === null) {
            return null;
        }

        try {
            $strip = $this->draw($event, $title);

            $images = [];
            foreach ([1, 2, 3] as $scale) {
                $image = clone $strip;
                if ($scale !== self::SCALE) {
                    $image->resizeImage(self::WIDTH * $scale, self::HEIGHT * $scale, Imagick::FILTER_LANCZOS, 1);
                }
                $image->setImageFormat('png32');
                $image->stripImage();
                $images[$scale] = $image->getImageBlob();
            }

            return $images;
        } catch (Throwable $exception) {
            $this->logger->warning('Wallet: the strip could not be drawn', [
                'event_id' => $event->eventId,
                'exception' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function drawableTitle(string $title): ?string
    {
        $title = preg_replace('/[\p{Extended_Pictographic}\x{FE0F}\x{200D}\x{1F3FB}-\x{1F3FF}]/u', '', $title) ?? '';
        $title = strtr(trim(preg_replace('/\s+/u', ' ', $title) ?? ''), self::REPLACED);

        return preg_match(self::FATFRANK_TEXT, $title) === 1 ? $title : null;
    }

    private function draw(WalletEventDTO $event, string $title): Imagick
    {
        $canvas = $this->layer();
        $ticket = new ImagickDraw;
        $ticket->setFillColor(new ImagickPixel($event->backgroundColor));
        $ticket->polygon($this->outline());
        $canvas->drawImage($ticket);
        $this->addLandscape($canvas, $event);

        $cover = $this->images->cover(
            $event->cover,
            $this->px(self::WIDTH - self::STUB),
            $this->px(self::HEIGHT),
        );
        if ($cover !== null) {
            $this->addStub($canvas, $cover);
        }

        $this->write($canvas, $title, $event->foregroundColor, ($cover !== null ? self::STUB : self::RIGHT) - self::PADDING);

        return $canvas;
    }

    /** Two mountain ridges, tone on tone; they move away from the color of the title, so it stays readable. */
    private function addLandscape(Imagick $canvas, WalletEventDTO $event): void
    {
        $accent = $event->backgroundColor;
        $darkTitle = array_sum(sscanf($event->foregroundColor, '#%02x%02x%02x')) < 382;
        $away = $darkTitle ? 255 : 0;
        $layer = $this->layer();

        foreach ([[1, 58, 0.1], [2, 38, 0.22]] as [$ridge, $height, $strength]) {
            $mountains = new ImagickDraw;
            $mountains->setFillColor(new ImagickPixel($this->mix($accent, $away, $strength)));
            $mountains->polygon($this->ridge($event->eventId * 10 + $ridge, $height));
            $layer->drawImage($mountains);
        }

        $this->cutToTicket($layer);
        $canvas->compositeImage($layer, Imagick::COMPOSITE_OVER, 0, 0);
    }

    /**
     * Rounded summits like those of the logo, the same ones each time for an event.
     *
     * @return array<int, array{x: float, y: float}>
     */
    private function ridge(int $seed, float $height): array
    {
        $summits = [];
        for ($i = 0; $i < 6; $i++) {
            $summits[] = [
                $i * 75 + $this->seeded($seed, $i * 3) * 50 - 25,
                $height * (0.5 + 0.5 * $this->seeded($seed, $i * 3 + 1)),
                26 + 20 * $this->seeded($seed, $i * 3 + 2),
            ];
        }

        $points = [['x' => 0, 'y' => $this->px(self::HEIGHT)]];
        for ($x = 0; $x <= self::WIDTH; $x += 1.5) {
            $rise = max(array_map(
                fn (array $summit) => $summit[1] / (1 + (abs($x - $summit[0]) / $summit[2]) ** 1.7),
                $summits,
            ));
            $points[] = ['x' => $x * self::SCALE, 'y' => (self::BOTTOM - $rise) * self::SCALE];
        }
        $points[] = ['x' => $this->px(self::WIDTH), 'y' => $this->px(self::HEIGHT)];

        return $points;
    }

    private function seeded(int $seed, int $index): float
    {
        return crc32("$seed-$index") / 0xFFFFFFFF;
    }

    private function mix(string $hex, int $target, float $weight): string
    {
        return vsprintf('#%02x%02x%02x', array_map(
            fn (int $channel) => (int) round($channel * (1 - $weight) + $target * $weight),
            sscanf($hex, '#%02x%02x%02x'),
        ));
    }

    private function cutToTicket(Imagick $layer): void
    {
        $mask = $this->layer();
        $shape = new ImagickDraw;
        $shape->setFillColor(new ImagickPixel('#ffffff'));
        $shape->polygon($this->outline());
        $mask->drawImage($shape);
        $layer->compositeImage($mask, Imagick::COMPOSITE_DSTIN, 0, 0);
    }

    /** The cover, cut by the outline of the ticket and by the perforation. */
    private function addStub(Imagick $canvas, string $cover): void
    {
        $photo = new Imagick;
        $photo->readImageBlob($cover);

        $layer = $this->layer();
        $layer->compositeImage($photo, Imagick::COMPOSITE_OVER, $this->px(self::STUB), 0);

        $this->cutToTicket($layer);

        $teeth = new ImagickDraw;
        $teeth->setFillColor(new ImagickPixel('#ffffff'));
        for ($y = self::TOP + 4; $y < self::BOTTOM; $y += 7) {
            $teeth->circle($this->px(self::STUB), $this->px($y), $this->px(self::STUB + 2.4), $this->px($y));
        }
        $perforation = $this->layer();
        $perforation->drawImage($teeth);
        $layer->compositeImage($perforation, Imagick::COMPOSITE_DSTOUT, 0, 0);

        $canvas->compositeImage($layer, Imagick::COMPOSITE_OVER, 0, 0);
    }

    private function write(Imagick $canvas, string $title, string $color, float $right): void
    {
        $left = self::LEFT + self::PADDING;
        $width = $this->px($right - $left);

        $text = new ImagickDraw;
        $text->setFont(resource_path('wallet/fatfrank.otf'));
        $text->setFillColor(new ImagickPixel($color));
        $text->setTextAntialias(true);

        for ($size = self::MAX_FONT_SIZE; ; $size--) {
            $text->setFontSize($this->px($size));
            $lines = $this->wrap($canvas, $text, $title, $width);
            $maxLines = $size > 24 ? 2 : 3;
            if (count($lines) <= $maxLines && $this->widest($canvas, $text, $lines) <= $width) {
                break;
            }
            if ($size <= self::MIN_FONT_SIZE) {
                $lines = $this->shorten($canvas, $text, $lines, $maxLines, $width);
                break;
            }
        }

        $lineHeight = $size * self::LINE_HEIGHT;
        $capHeight = $size * 0.7;
        $baseline = (self::HEIGHT - $lineHeight * (count($lines) - 1) + $capHeight) / 2;
        foreach ($lines as $index => $line) {
            $canvas->annotateImage($text, $this->px($left), $this->px($baseline + $index * $lineHeight), 0, $line);
        }
    }

    /** @return string[] */
    private function wrap(Imagick $canvas, ImagickDraw $text, string $title, float $width): array
    {
        $lines = [];
        $line = '';
        foreach (explode(' ', $title) as $word) {
            $longer = $line === '' ? $word : "$line $word";
            if ($line !== '' && $this->widest($canvas, $text, [$longer]) > $width) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $longer;
            }
        }
        $lines[] = $line;

        return $lines;
    }

    /**
     * @param  string[]  $lines
     * @return string[]
     */
    private function shorten(Imagick $canvas, ImagickDraw $text, array $lines, int $maxLines, float $width): array
    {
        $cut = count($lines) > $maxLines;
        $lines = array_slice($lines, 0, $maxLines);
        $last = count($lines) - 1;

        foreach ($lines as $index => $line) {
            $ellipsis = $cut && $index === $last ? '...' : '';
            while ($line !== '' && $this->widest($canvas, $text, [$line.$ellipsis]) > $width) {
                $line = rtrim(mb_substr($line, 0, -1));
                $ellipsis = '...';
            }
            $lines[$index] = $line.$ellipsis;
        }

        return $lines;
    }

    /** @param string[] $lines */
    private function widest(Imagick $canvas, ImagickDraw $text, array $lines): float
    {
        return max(array_map(
            fn (string $line) => $canvas->queryFontMetrics($text, $line, false)['textWidth'],
            $lines,
        ));
    }

    /**
     * The outline of the Dehors ticket: rounded corners, a notch on each side, edges that waver a little.
     *
     * @return array<int, array{x: float, y: float}>
     */
    private function outline(): array
    {
        $middle = (self::TOP + self::BOTTOM) / 2;
        $points = [
            ...$this->arc(self::LEFT + self::CORNER, self::TOP + self::CORNER, self::CORNER, 180, 270),
            ...$this->arc(self::RIGHT - self::CORNER, self::TOP + self::CORNER, self::CORNER, 270, 360),
            ...$this->arc(self::RIGHT, $middle, self::NOTCH, 270, 90),
            ...$this->arc(self::RIGHT - self::CORNER, self::BOTTOM - self::CORNER, self::CORNER, 0, 90),
            ...$this->arc(self::LEFT + self::CORNER, self::BOTTOM - self::CORNER, self::CORNER, 90, 180),
            ...$this->arc(self::LEFT, $middle, self::NOTCH, 90, -90),
        ];

        $outline = [];
        foreach ($points as $index => [$x, $y]) {
            [$nextX, $nextY] = $points[($index + 1) % count($points)];
            $steps = max(1, (int) ceil(hypot($nextX - $x, $nextY - $y) / 3));
            for ($step = 0; $step < $steps; $step++) {
                $px = $x + ($nextX - $x) * $step / $steps;
                $py = $y + ($nextY - $y) * $step / $steps;
                $outline[] = [
                    'x' => self::SCALE * ($px + 0.9 * sin($py / 11 + $px / 90)),
                    'y' => self::SCALE * ($py + 1.1 * sin($px / 31 + $py / 40) + 0.6 * sin($px / 13)),
                ];
            }
        }

        return $outline;
    }

    /** @return array<int, array{float, float}> */
    private function arc(float $x, float $y, float $radius, int $from, int $to): array
    {
        return array_map(function (int $step) use ($x, $y, $radius, $from, $to) {
            $angle = deg2rad($from + ($to - $from) * $step / 16);

            return [$x + $radius * cos($angle), $y + $radius * sin($angle)];
        }, range(0, 16));
    }

    private function layer(): Imagick
    {
        $layer = new Imagick;
        $layer->newImage($this->px(self::WIDTH), $this->px(self::HEIGHT), new ImagickPixel('transparent'), 'png32');

        return $layer;
    }

    private function px(float $points): int
    {
        return (int) round($points * self::SCALE);
    }
}
