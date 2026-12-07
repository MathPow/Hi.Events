<?php

namespace HiEvents\Http\Actions\Organizers\PageImport;

use HiEvents\DomainObjects\OrganizerDomainObject;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Services\Application\Handlers\Organizer\PageImport\DTO\ImportOrganizerPageDTO;
use HiEvents\Services\Application\Handlers\Organizer\PageImport\ImportOrganizerPageHandler;
use HiEvents\Services\Infrastructure\WebPage\UnsafeUrlException;
use HiEvents\Services\Infrastructure\WebPage\WebPageFetchException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Suggestions for « Ma page » and a first event from up to three of the organizer's pages; nothing is saved. */
class ImportOrganizerPageAction extends BaseAction
{
    public function __construct(
        private readonly ImportOrganizerPageHandler $handler,
    )
    {
    }

    /**
     * @throws ValidationException
     */
    public function __invoke(Request $request, int $organizerId): JsonResponse
    {
        $this->isActionAuthorized($organizerId, OrganizerDomainObject::class);

        $validated = $request->validate([
            'urls' => ['required_without:url', 'array', 'min:1', 'max:3'],
            'urls.*' => ['required', 'string', 'max:2048'],
            'url' => ['required_without:urls', 'string', 'max:2048'],
            'texts' => ['sometimes', 'boolean'],
        ]);

        try {
            $suggestion = $this->handler->handle(new ImportOrganizerPageDTO(
                accountId: $this->getAuthenticatedAccountId(),
                userId: $this->getAuthenticatedUser()->getId(),
                urls: $validated['urls'] ?? [$validated['url']],
                withTexts: $validated['texts'] ?? true,
            ));
        } catch (UnsafeUrlException|WebPageFetchException $exception) {
            throw ValidationException::withMessages([isset($validated['urls']) ? 'urls' : 'url' => $exception->getMessage()]);
        }

        return $this->jsonResponse($suggestion->toArray());
    }
}
