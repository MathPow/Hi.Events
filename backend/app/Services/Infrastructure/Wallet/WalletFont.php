<?php

declare(strict_types=1);

namespace HiEvents\Services\Infrastructure\Wallet;

/** FatFrank, the brand's font, for the texts drawn in the images of a pass. It only has Latin letters. */
class WalletFont
{
    private const FATFRANK_TEXT = '/^[ !-$&-?A-Z\[\]_a-z|À-ÂÄ-ÏÑ-ÖØ-Ýßà-âä-ïñ-öø-ýÿŒœŸ–—]+$/u';

    private const REPLACED = ['’' => "'", '‘' => "'", '“' => '"', '”' => '"', '«' => '"', '»' => '"', '…' => '...', '·' => '-', '•' => '-'];

    public function path(): string
    {
        return resource_path('wallet/fatfrank.otf');
    }

    /** The text with only what the font can write; null when it cannot write it. */
    public function drawable(string $text): ?string
    {
        $text = preg_replace('/[\p{Extended_Pictographic}\x{FE0F}\x{200D}\x{1F3FB}-\x{1F3FF}]/u', '', $text) ?? '';
        $text = strtr(trim(preg_replace('/\s+/u', ' ', $text) ?? ''), self::REPLACED);

        return preg_match(self::FATFRANK_TEXT, $text) === 1 ? $text : null;
    }
}
