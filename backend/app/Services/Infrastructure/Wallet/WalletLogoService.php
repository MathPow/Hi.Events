<?php

declare(strict_types=1);

namespace HiEvents\Services\Infrastructure\Wallet;

use Imagick;
use ImagickDraw;
use ImagickPixel;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The logo with the organizer's name beside it on two lines, in one image: Wallet writes a name on a
 * single line, which runs into the date when both are long. In Inter, close to the iPhone's own font
 * (which cannot be used outside Apple's apps).
 */
class WalletLogoService
{
    /** The largest logo Wallet shows. */
    private const WIDTH = 160;
    private const HEIGHT = 50;

    private const SCALE = 3;
    private const GAP = 9;
    private const MAX_FONT_SIZE = 16;
    private const MIN_FONT_SIZE = 11;
    private const LINE_HEIGHT = 1.12;
    private const CAP_HEIGHT = 0.73;

    // Measured on an iPhone: the room from the name to the right edge of the date, and the sizes at
    // which Inter is as wide as Wallet's texts.
    private const HEADER_WIDTH = 271;
    private const HEADER_GAP = 12;
    private const WALLET_NAME_SIZE = 17.4;
    private const WALLET_LABEL_SIZE = 11.4;
    private const WALLET_VALUE_SIZE = 18.0;

    private const WRITABLE = '/^[\p{Latin}\p{Greek}\p{Cyrillic}\p{M}\p{Nd} !-\/:-@\[-`{-~’‘“”«»…·•–—°]+$/u';

    public function __construct(
        private readonly LoggerInterface $logger,
    )
    {
    }

    /** Whether the name, written by Wallet on one line beside a square logo, would touch the date. */
    public function touchesDate(string $name, ?string $label, ?string $value): bool
    {
        $canvas = new Imagick();
        $date = max(
            $this->widest($canvas, [mb_strtoupper((string)$label)], self::WALLET_LABEL_SIZE),
            $this->widest($canvas, [(string)$value], self::WALLET_VALUE_SIZE),
        );

        return ($this->widest($canvas, [$name], self::WALLET_NAME_SIZE) + $date) / self::SCALE
            > self::HEADER_WIDTH - self::HEADER_GAP;
    }

    /**
     * @param string $logo PNG of 150 × 150 px
     * @return array<int, string>|null scale => PNG; null when the name cannot be drawn
     */
    public function withName(string $logo, string $name, string $color): ?array
    {
        $name = trim((string)preg_replace('/\s+/u', ' ', $name));
        if (!preg_match(self::WRITABLE, $name)) {
            return null;
        }

        try {
            $canvas = new Imagick();
            $canvas->newImage(self::WIDTH * self::SCALE, self::HEIGHT * self::SCALE, new ImagickPixel('transparent'), 'png32');
            $image = new Imagick();
            $image->readImageBlob($logo);
            $canvas->compositeImage($image, Imagick::COMPOSITE_OVER, 0, 0);

            $left = (self::HEIGHT + self::GAP) * self::SCALE;
            [$lines, $size] = $this->fit($canvas, $name, self::WIDTH * self::SCALE - $left);
            $lineHeight = $size * self::LINE_HEIGHT;
            $baseline = (self::HEIGHT + $size * self::CAP_HEIGHT - (count($lines) - 1) * $lineHeight) / 2;
            foreach ($lines as $index => $line) {
                $canvas->annotateImage($this->text($size, $color), $left, ($baseline + $index * $lineHeight) * self::SCALE, 0, $line);
            }

            $images = [];
            foreach ([1, 2, 3] as $scale) {
                $copy = clone $canvas;
                if ($scale !== self::SCALE) {
                    $copy->resizeImage(self::WIDTH * $scale, self::HEIGHT * $scale, Imagick::FILTER_LANCZOS, 1);
                }
                $copy->setImageFormat('png32');
                $copy->stripImage();
                $images[$scale] = $copy->getImageBlob();
            }

            return $images;
        } catch (Throwable $exception) {
            $this->logger->warning('Wallet: the name could not be drawn beside the logo', ['exception' => $exception->getMessage()]);

            return null;
        }
    }

    /** @return array{0: string[], 1: int} the lines and the size of the font */
    private function fit(Imagick $canvas, string $name, int $width): array
    {
        for ($size = self::MAX_FONT_SIZE; ; $size--) {
            $lines = $this->split($canvas, $name, $size);
            if ($this->widest($canvas, $lines, $size) <= $width) {
                return [$lines, $size];
            }
            if ($size <= self::MIN_FONT_SIZE) {
                return [array_map(fn(string $line) => $this->shorten($canvas, $line, $size, $width), $lines), $size];
            }
        }
    }

    /**
     * Two lines as even as possible.
     *
     * @return string[]
     */
    private function split(Imagick $canvas, string $name, int $size): array
    {
        $words = explode(' ', $name);
        $best = [$name];
        for ($i = 1, $count = count($words); $i < $count; $i++) {
            $lines = [implode(' ', array_slice($words, 0, $i)), implode(' ', array_slice($words, $i))];
            if ($this->widest($canvas, $lines, $size) < $this->widest($canvas, $best, $size)) {
                $best = $lines;
            }
        }

        return $best;
    }

    private function shorten(Imagick $canvas, string $line, int $size, int $width): string
    {
        if ($this->widest($canvas, [$line], $size) <= $width) {
            return $line;
        }
        while ($line !== '' && $this->widest($canvas, [$line . '…'], $size) > $width) {
            $line = rtrim(mb_substr($line, 0, -1));
        }

        return $line . '…';
    }

    /** @param string[] $lines */
    private function widest(Imagick $canvas, array $lines, float $size): float
    {
        return max(array_map(
            fn(string $line) => $canvas->queryFontMetrics($this->text($size), $line, false)['textWidth'],
            $lines,
        ));
    }

    private function text(float $size, string $color = '#000000'): ImagickDraw
    {
        $text = new ImagickDraw();
        $text->setFont(resource_path('wallet/Inter-Medium.ttf'));
        $text->setFontSize($size * self::SCALE);
        $text->setFillColor(new ImagickPixel($color));
        $text->setTextAntialias(true);

        return $text;
    }
}
