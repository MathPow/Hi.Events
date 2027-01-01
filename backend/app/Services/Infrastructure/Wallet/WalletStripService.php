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
 * The band of the Apple pass: the event's photo over the full width, its bottom edge cut by hand, and the
 * title and the place in FatFrank on a veil of the accent color. Without a cover, mountain ridges of the event's own.
 * Null when the title cannot be written in FatFrank: the pass then keeps Wallet's own layout.
 */
class WalletStripService
{
    private const WIDTH = 375;

    /** The tallest band Wallet shows: the one of store cards (event tickets stop at 98). */
    private const HEIGHT = 144;

    private const SCALE = 3;

    private const PADDING = 16;

    /** The corners of the card itself. */
    private const CORNER = 12;

    /** Left empty under the crest: Wallet sets the first line of text right below the band. */
    private const BOTTOM_GAP = 6;

    /** How far the crest under the photo rises, at its summit. */
    private const CREST_HEIGHT = 26;

    /**
     * The crest between two sections of dehorsqc.com (section-creme-tuile.svg), from its summit (0) to its
     * hollows (91), at even steps; the summit comes on the right, clear of the title.
     */
    private const CREST = [
        53, 52, 53, 55, 57, 57, 57, 57, 57, 56, 56, 59, 63, 67, 70, 72, 74, 75,
        76, 78, 85, 90, 91, 90, 90, 89, 88, 87, 87, 86, 86, 88, 89, 86, 81, 78,
        77, 76, 75, 75, 74, 74, 74, 75, 78, 81, 81, 82, 82, 81, 80, 79, 77, 73,
        69, 67, 65, 63, 60, 57, 53, 50, 46, 42, 39, 36, 33, 28, 23, 19, 17, 16,
        14, 11, 9, 7, 6, 5, 4, 2, 0, 0, 2, 2, 3, 5, 6, 6, 7, 9,
        11, 14, 18, 24, 30, 36, 40, 43, 46, 46, 45, 44, 46, 48, 51, 52, 53,
    ];

    /** Well above the crest: the text never touches it. */
    private const TEXT_BOTTOM = 101;

    private const PLACE_FONT_SIZE = 14;

    private const PLACE_GAP = 11;

    private const MAX_FONT_SIZE = 34;

    private const MIN_FONT_SIZE = 16;

    /** The text keeps to the left, where the accent color is; the photo clears on the right. */
    private const TEXT_WIDTH = 236;

    private const VEIL_FADE = 60;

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
        $title = $this->drawable($event->title);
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

    /** Whether the band carries the place too, or the pass has to show it in a field. */
    public function showsPlace(WalletEventDTO $event): bool
    {
        return $event->placeLine !== null && $this->drawable($event->placeLine) !== null;
    }

    private function drawable(string $title): ?string
    {
        $title = preg_replace('/[\p{Extended_Pictographic}\x{FE0F}\x{200D}\x{1F3FB}-\x{1F3FF}]/u', '', $title) ?? '';
        $title = strtr(trim(preg_replace('/\s+/u', ' ', $title) ?? ''), self::REPLACED);

        return preg_match(self::FATFRANK_TEXT, $title) === 1 ? $title : null;
    }

    private function draw(WalletEventDTO $event, string $title): Imagick
    {
        $canvas = $this->layer($event->backgroundColor);
        $text = $this->layout($canvas, $title, $this->showsPlace($event) ? $this->drawable($event->placeLine) : null);

        $cover = $this->images->cover($event->cover, $this->px(self::WIDTH), $this->px(self::HEIGHT));
        if ($cover !== null) {
            $photo = new Imagick;
            $photo->readImageBlob($cover);
            $canvas->compositeImage($photo, Imagick::COMPOSITE_OVER, 0, 0);
            $this->addVeil($canvas, $event->backgroundColor, $text['right']);
        } else {
            $this->addLandscape($canvas, $event);
        }

        $this->write($canvas, $text, $event->foregroundColor);
        $this->cutEdges($canvas);

        return $canvas;
    }

    /** A tint of the accent color from the left, enough to read the text, gone soon after it: the photo stays visible. */
    private function addVeil(Imagick $canvas, string $accent, float $textRight): void
    {
        [$r, $g, $b] = sscanf($accent, '#%02x%02x%02x');
        $color = fn (float $opacity) => "rgba($r,$g,$b,$opacity)";
        $end = $this->px($textRight);
        $clear = min($this->px(self::WIDTH), $end + $this->px(self::VEIL_FADE));

        foreach ([[0, $end, 0.86, 0.4], [$end, $clear, 0.4, 0]] as [$from, $to, $left, $right]) {
            // Drawn from top to bottom, then turned: the first color ends up on the left.
            $veil = new Imagick;
            $veil->newPseudoImage($this->px(self::HEIGHT), $to - $from, 'gradient:'.$color($left).'-'.$color($right));
            $veil->rotateImage(new ImagickPixel('transparent'), -90);
            $veil->setImagePage(0, 0, 0, 0);
            $canvas->compositeImage($veil, Imagick::COMPOSITE_OVER, $from, 0);
        }
    }

    /** Two mountain ridges, tone on tone; they move away from the color of the title, so it stays readable. */
    private function addLandscape(Imagick $canvas, WalletEventDTO $event): void
    {
        $accent = $event->backgroundColor;
        $darkTitle = array_sum(sscanf($event->foregroundColor, '#%02x%02x%02x')) < 382;
        $away = $darkTitle ? 255 : 0;
        $layer = $this->layer();

        foreach ([[1, 104, 0.1], [2, 70, 0.22]] as [$ridge, $height, $strength]) {
            $mountains = new ImagickDraw;
            $mountains->setFillColor(new ImagickPixel($this->mix($accent, $away, $strength)));
            $mountains->polygon($this->ridge($event->eventId * 10 + $ridge, $height));
            $layer->drawImage($mountains);
        }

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
            $points[] = ['x' => $x * self::SCALE, 'y' => (self::HEIGHT - $rise) * self::SCALE];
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

    /** Rounded corners at the top, and the crest of the site's sections at the bottom. */
    private function cutEdges(Imagick $canvas): void
    {
        $points = $this->corner(self::CORNER, 180);
        array_unshift($points, ['x' => 0, 'y' => $this->px(self::HEIGHT - self::CREST_HEIGHT)]);
        array_push($points, ...$this->corner(self::WIDTH - self::CORNER, 270));
        $last = count(self::CREST) - 1;
        for ($i = $last; $i >= 0; $i--) {
            $points[] = [
                'x' => $this->px(self::WIDTH) * $i / $last,
                'y' => self::SCALE * (self::HEIGHT - self::BOTTOM_GAP - self::CREST_HEIGHT * (1 - self::CREST[$i] / 91)),
            ];
        }

        $mask = $this->layer();
        $shape = new ImagickDraw;
        $shape->setFillColor(new ImagickPixel('#ffffff'));
        $shape->polygon($points);
        $mask->drawImage($shape);
        $canvas->compositeImage($mask, Imagick::COMPOSITE_DSTIN, 0, 0);
    }

    /** @return array<int, array{x: float, y: float}> */
    private function corner(float $centerX, int $from): array
    {
        return array_map(fn (int $degrees) => [
            'x' => self::SCALE * ($centerX + self::CORNER * cos(deg2rad($degrees))),
            'y' => self::SCALE * self::CORNER * (1 + sin(deg2rad($degrees))),
        ], range($from, $from + 90, 5));
    }

    /**
     * The title as large as fits, standing on the place, at the bottom left of the band.
     *
     * @return array{lines: string[], size: int, baseline: float, right: float, place: ?string}
     */
    private function layout(Imagick $canvas, string $title, ?string $place): array
    {
        $width = $this->px(self::TEXT_WIDTH);

        for ($size = self::MAX_FONT_SIZE; ; $size--) {
            $text = $this->font($size);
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

        if ($place !== null) {
            $place = $this->shorten($canvas, $this->font(self::PLACE_FONT_SIZE), [$place], 1, $width)[0];
        }

        $last = self::TEXT_BOTTOM - ($place !== null ? self::PLACE_FONT_SIZE * 0.7 + self::PLACE_GAP : 0);
        $first = $last - (count($lines) - 1) * $size * self::LINE_HEIGHT;

        $widest = max(
            $this->widest($canvas, $this->font($size), $lines),
            $place !== null ? $this->widest($canvas, $this->font(self::PLACE_FONT_SIZE), [$place]) : 0,
        );

        return [
            'lines' => $lines,
            'size' => $size,
            'baseline' => $first,
            'right' => self::PADDING + $widest / self::SCALE,
            'place' => $place,
        ];
    }

    /** @param array{lines: string[], size: int, baseline: float, right: float, place: ?string} $text */
    private function write(Imagick $canvas, array $text, string $color): void
    {
        $left = $this->px(self::PADDING);
        foreach ($text['lines'] as $index => $line) {
            $baseline = $text['baseline'] + $index * $text['size'] * self::LINE_HEIGHT;
            $canvas->annotateImage($this->font($text['size'], $color), $left, $this->px($baseline), 0, $line);
        }
        if ($text['place'] !== null) {
            $canvas->annotateImage($this->font(self::PLACE_FONT_SIZE, $color), $left, $this->px(self::TEXT_BOTTOM), 0, $text['place']);
        }
    }

    private function font(int $size, string $color = '#000000'): ImagickDraw
    {
        $text = new ImagickDraw;
        $text->setFont(resource_path('wallet/fatfrank.otf'));
        $text->setFontSize($this->px($size));
        $text->setFillColor(new ImagickPixel($color));
        $text->setTextAntialias(true);

        return $text;
    }

    /** @return string[] */
    private function wrap(Imagick $canvas, ImagickDraw $text, string $title, float $width): array
    {
        $lines = [];
        $line = '';
        foreach (preg_split('/ (?![:;!?])/', $title) as $word) {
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

    private function layer(string $color = 'transparent'): Imagick
    {
        $layer = new Imagick;
        $layer->newImage($this->px(self::WIDTH), $this->px(self::HEIGHT), new ImagickPixel($color), 'png32');

        return $layer;
    }

    private function px(float $points): int
    {
        return (int) round($points * self::SCALE);
    }
}
