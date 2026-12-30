<?php

declare(strict_types=1);

namespace HiEvents\Http\Actions\Products;

use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Services\Application\Handlers\Product\HideReusableProductHandler;
use Illuminate\Http\Response;

class HideReusableProductAction extends BaseAction
{
    public function __construct(
        private readonly HideReusableProductHandler $hideReusableProductHandler,
    )
    {
    }

    public function __invoke(int $eventId, int $productId): Response
    {
        $this->isActionAuthorized($eventId, EventDomainObject::class);

        $this->hideReusableProductHandler->handle($eventId, $productId);

        return $this->deletedResponse();
    }
}
