<?php

namespace HiEvents\Services\Application\Handlers\Organizer\PageImport;

use HiEvents\Services\Application\Handlers\Organizer\PageImport\DTO\ImportOrganizerPageDTO;
use HiEvents\Services\Application\Handlers\Organizer\PageImport\DTO\OrganizerPageSuggestionDTO;
use HiEvents\Services\Domain\Assistant\AssistantQuotaService;
use HiEvents\Services\Domain\Organizer\PageImport\AccentColorPicker;
use HiEvents\Services\Domain\Organizer\PageImport\ChosenImage;
use HiEvents\Services\Domain\Organizer\PageImport\HostingPlatforms;
use HiEvents\Services\Domain\Organizer\PageImport\ImportedPage;
use HiEvents\Services\Domain\Organizer\PageImport\PageImageChooser;
use HiEvents\Services\Domain\Organizer\PageImport\PageTexts;
use HiEvents\Services\Domain\Organizer\PageImport\PageTextWriter;
use HiEvents\Services\Domain\Organizer\PageImport\WebsiteReader;
use HiEvents\Services\Domain\Organizer\PageImport\WebsiteSnapshot;
use HiEvents\Services\Infrastructure\WebPage\SafeWebFetcher;
use HiEvents\Services\Infrastructure\WebPage\UnsafeUrlException;
use HiEvents\Services\Infrastructure\WebPage\WebPageFetchException;
use Imagick;
use Throwable;

/**
 * « Remplir depuis votre site ou votre Instagram » de « Ma page » et de l'accueil
 * des nouveaux comptes : jusqu'a trois pages sont lues, leurs images choisies, leur
 * couleur reprise, et l'assistant en tire les textes, le lieu et le prochain
 * evenement. Sur une billetterie ou un reseau, seul ce qui est a l'organisateur
 * est garde. Rien n'est enregistre ici.
 */
class ImportOrganizerPageHandler
{
    private const MAX_PAGE_BYTES = 2 * 1024 * 1024;

    /** En dessous, la page n'a presque rien montre (Instagram sans compte, page vide). */
    private const LIMITED_TEXT = 200;

    private const INSTAGRAM_REFUSALS = [401, 403, 429];

    public function __construct(
        private readonly SafeWebFetcher        $fetcher,
        private readonly WebsiteReader         $reader,
        private readonly PageImageChooser      $imageChooser,
        private readonly AccentColorPicker     $accentPicker,
        private readonly PageTextWriter        $textWriter,
        private readonly AssistantQuotaService $quotaService,
        private readonly HostingPlatforms      $platforms,
    )
    {
    }

    /**
     * @throws UnsafeUrlException
     * @throws WebPageFetchException
     */
    public function handle(ImportOrganizerPageDTO $dto): OrganizerPageSuggestionDTO
    {
        $urls = array_values(array_unique(array_filter(array_map('trim', $dto->urls))));
        $pages = [];
        $skipped = [];
        $firstError = null;

        // Une adresse qui ne se lit pas n'empeche pas les autres ; seule, son erreur est rendue telle quelle.
        foreach ($urls as $url) {
            try {
                $pages[] = $this->read($url);
            } catch (UnsafeUrlException|WebPageFetchException $exception) {
                if (count($urls) === 1) {
                    throw $exception;
                }
                $firstError ??= $exception;
                $skipped[] = ['url' => $url, 'reason' => $exception->getMessage()];
            }
        }
        if ($pages === []) {
            throw $firstError ?? new WebPageFetchException(__('This address is not a web page.'));
        }

        // Le logo d'un site d'abord, sinon la photo de profil Instagram ; sur une billetterie, ce sont les siens.
        $logo = null;
        $logoPage = null;
        foreach ([...$this->websites($pages), ...$this->instagrams($pages)] as $page) {
            $logo = $page->isWebsite()
                ? $this->imageChooser->logo($page->snapshot->logoCandidates)
                : $this->imageChooser->logo($page->snapshot->coverCandidates);
            if ($logo !== null) {
                $logoPage = $page;
                break;
            }
        }

        // Sur Instagram, l'image de la page est la photo de profil : un logo, pas une couverture.
        $cover = null;
        foreach ([...$this->websites($pages), ...$this->onPlatforms($pages)] as $page) {
            $cover = $this->imageChooser->cover(array_values(array_filter(
                $page->snapshot->coverCandidates,
                fn(string $candidate) => $candidate !== $logo?->url
                    && ($page->platform === null || !$this->platforms->isGenericImage($candidate)),
            )));
            if ($cover !== null) {
                break;
            }
        }

        $accent = null;
        foreach ([...$this->websites($pages), ...$this->instagrams($pages)] as $page) {
            $accent = $this->accentPicker->pick($page->snapshot->themeColor, $page === $logoPage ? $logo?->bytes : null);
            if ($accent !== null) {
                break;
            }
        }

        $texts = $dto->withTexts ? $this->texts($pages, $dto) : null;
        $first = $pages[0];
        $website = $this->websites($pages)[0] ?? null;
        $allOnPlatforms = count($this->onPlatforms($pages)) === count($pages);

        return new OrganizerPageSuggestionDTO(
            source_url: $first->snapshot->url,
            source: $first->source,
            platform: $allOnPlatforms ? $first->platform : null,
            name: $texts?->name ?? $this->fallbackName($pages),
            description: $texts?->descriptionHtml ?? ($dto->withTexts ? $this->fallbackDescription($pages) : null),
            accent: $accent,
            logo: $this->dataUrl($logo, 1000),
            cover: $this->dataUrl($cover, 2400),
            social_links: $this->socialLinks($pages),
            faqs: $texts?->faqs ?? [],
            written_by_assistant: $texts !== null,
            // Sans compte, Instagram ne montre que la photo et la bio.
            limited: array_reduce($pages, fn(bool $limited, ImportedPage $page) => $limited
                && ($page->source === 'instagram' || mb_strlen($page->snapshot->text) < self::LIMITED_TEXT), true),
            website_url: $website !== null ? $this->origin($website->snapshot->url) : null,
            location: $texts?->location,
            event: $texts?->event,
            skipped: $skipped,
            instagram_refused: array_filter($pages, fn(ImportedPage $page) => $page->refused) !== [],
        );
    }

    /**
     * @throws UnsafeUrlException
     * @throws WebPageFetchException
     */
    private function read(string $url): ImportedPage
    {
        $url = $this->fetcher->normalize($url);
        $social = $this->reader->socialLink($url);
        $isInstagram = $social !== null && $social[0] === 'instagram';

        try {
            $page = $this->fetcher->fetch($url, self::MAX_PAGE_BYTES, truncate: true);
        } catch (WebPageFetchException $exception) {
            if ($isInstagram && in_array($exception->getCode(), self::INSTAGRAM_REFUSALS, true)) {
                return $this->refusedInstagram($url, $social);
            }
            throw $exception;
        }
        // Instagram qui refuse de montrer le compte redirige vers sa connexion : son logo et son nom a lui.
        if ($isInstagram && preg_match('#^/(accounts/login|challenge)(/|$)#', (string)parse_url($page->url, PHP_URL_PATH))) {
            return $this->refusedInstagram($url, $social);
        }
        if (!$page->isHtml()) {
            throw new WebPageFetchException(__('This address is not a web page.'));
        }
        $platform = $this->platforms->of($page->url);
        if ($platform !== null && $this->platforms->isHomePage($page->url)) {
            throw new WebPageFetchException(__('This is the home page of :platform. Paste the address of your own page or of one of your events.', ['platform' => $platform]));
        }
        $snapshot = $this->reader->read($page, $platform !== null
            ? fn(string $handle) => $this->platforms->isNamedAfter($platform, $handle)
            : null);

        return new ImportedPage(
            snapshot: $snapshot,
            source: $isInstagram ? 'instagram' : ($platform !== null ? 'platform' : 'website'),
            platform: $platform,
            social: $social,
        );
    }

    /** @param array{0: string, 1: string} $social */
    private function refusedInstagram(string $url, array $social): ImportedPage
    {
        return new ImportedPage(
            snapshot: new WebsiteSnapshot(
                url: $url,
                names: [],
                descriptions: [],
                themeColor: null,
                logoCandidates: [],
                coverCandidates: [],
                socialLinks: [],
                text: '',
            ),
            source: 'instagram',
            platform: null,
            social: $social,
            refused: true,
        );
    }

    /** @param list<ImportedPage> $pages @return list<ImportedPage> */
    private function websites(array $pages): array
    {
        return array_values(array_filter($pages, fn(ImportedPage $page) => $page->isWebsite()));
    }

    /** @param list<ImportedPage> $pages @return list<ImportedPage> */
    private function instagrams(array $pages): array
    {
        return array_values(array_filter($pages, fn(ImportedPage $page) => $page->source === 'instagram'));
    }

    /** @param list<ImportedPage> $pages @return list<ImportedPage> */
    private function onPlatforms(array $pages): array
    {
        return array_values(array_filter($pages, fn(ImportedPage $page) => $page->platform !== null));
    }

    /**
     * Par l'assistant quand il est la et qu'il reste des tours aujourd'hui ; sinon tel quel.
     *
     * @param list<ImportedPage> $pages
     */
    private function texts(array $pages, ImportOrganizerPageDTO $dto): ?PageTexts
    {
        // Rien a lire (Facebook sans compte) : pas de tour paye pour rien.
        $readable = array_filter($pages, fn(ImportedPage $page) => $page->snapshot->text !== '' || $page->snapshot->descriptions !== []);
        if ($readable === []) {
            return null;
        }
        if (!$this->textWriter->isAvailable() || !$this->quotaService->consume($dto->accountId)) {
            return null;
        }

        return $this->textWriter->write($pages, $dto->accountId, $dto->userId);
    }

    /**
     * Les comptes colles passent en premier, puis ceux trouves sur les pages ; un seul par reseau.
     *
     * @param list<ImportedPage> $pages
     * @return list<array{platform: string, handle: string}>
     */
    private function socialLinks(array $pages): array
    {
        $links = [];
        foreach ($pages as $page) {
            if ($page->social !== null) {
                $links[] = ['platform' => $page->social[0], 'handle' => $page->social[1]];
            }
        }
        foreach ($pages as $page) {
            array_push($links, ...$page->snapshot->socialLinks);
        }

        $kept = [];
        foreach ($links as $link) {
            $kept[$link['platform']] ??= $link;
        }

        return array_values($kept);
    }

    private function origin(string $url): string
    {
        $parts = parse_url($url);

        return ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '');
    }

    /** @param list<ImportedPage> $pages */
    private function fallbackName(array $pages): ?string
    {
        foreach ($pages as $page) {
            $name = $page->platform !== null
                ? $this->organizerOnPlatform($page->snapshot, $page->platform)
                : $this->nameOf($page->snapshot);
            if ($name !== null) {
                return $name;
            }
        }

        return null;
    }

    /** @param list<ImportedPage> $pages */
    private function fallbackDescription(array $pages): ?string
    {
        foreach ($pages as $page) {
            if ($page->platform !== null) {
                continue;
            }
            $description = $this->descriptionOf($page->snapshot, $page->source === 'instagram');
            if ($description !== null) {
                return $description;
            }
        }

        return null;
    }

    /** Sans l'assistant : l'organisateur declare, « Club X presente … » dans le titre, ou le seul nom qui n'est pas celui de la plateforme. */
    private function organizerOnPlatform(WebsiteSnapshot $snapshot, string $platform): ?string
    {
        if ($snapshot->organizerName !== null) {
            return $snapshot->organizerName;
        }
        foreach ($snapshot->names as $name) {
            if (preg_match('/^(.{2,60}?)\s+(?:présente|presente|presents)\s/iu', $name, $match)) {
                return trim($match[1]);
            }
        }

        $others = array_values(array_filter($snapshot->names, fn(string $name) => !$this->platforms->isNamedAfter($platform, $name)));

        return count($others) === 1 ? $others[0] : null;
    }

    /** « Club X (@clubx) • Instagram photos and videos », « Accueil | Club X » => le nom seul. */
    private function nameOf(WebsiteSnapshot $snapshot): ?string
    {
        $name = $snapshot->names[0] ?? null;
        if ($name === null) {
            return null;
        }
        $name = preg_replace('/\s*\(@[^)]*\).*$/u', '', $name);
        $parts = preg_split('/\s+[|•–—-]\s+/u', $name);

        return trim(count($parts) > 1 && preg_match('/^(accueil|home|bienvenue|welcome)$/iu', trim($parts[0])) ? $parts[1] : $parts[0]) ?: null;
    }

    private function descriptionOf(WebsiteSnapshot $snapshot, bool $isInstagram): ?string
    {
        $description = $snapshot->descriptions[0] ?? null;

        // « 90 abonnés, 67 abonnements… – Club (@club) sur Instagram : « la bio » » : la bio seule, s'il y en a une.
        if ($isInstagram && $description !== null) {
            $description = preg_match('/(?:on|sur) Instagram\s*:\s*[«"“]\s*(.+?)\s*[»"”]\s*$/su', $description, $match) ? $match[1] : null;
        }

        return $description !== null ? '<p>' . htmlspecialchars($description, ENT_NOQUOTES, 'UTF-8') . '</p>' : null;
    }

    /** L'image prete pour le brouillon, reduite si elle est plus large que $maxWidth. */
    private function dataUrl(?ChosenImage $image, int $maxWidth): ?string
    {
        if ($image === null) {
            return null;
        }

        $bytes = $image->bytes;
        $mime = $image->mimeType;

        if ($image->width > $maxWidth || strlen($bytes) > 2 * 1024 * 1024) {
            try {
                $resized = new Imagick();
                $resized->readImageBlob($bytes);
                $resized->setIteratorIndex(0);
                $resized->thumbnailImage(min($maxWidth, $image->width), 0);
                if ($mime !== 'image/png') {
                    $resized->setImageFormat('jpeg');
                    $resized->setImageCompressionQuality(85);
                    $mime = 'image/jpeg';
                }
                $bytes = $resized->getImageBlob();
                $resized->clear();
            } catch (Throwable) {
                // Telle quelle : le serveur la reduira a l'envoi.
            }
        }

        return sprintf('data:%s;base64,%s', $mime, base64_encode($bytes));
    }
}
