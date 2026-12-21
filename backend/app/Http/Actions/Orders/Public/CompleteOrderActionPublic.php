<?php

declare(strict_types=1);

namespace HiEvents\Http\Actions\Orders\Public;

use HiEvents\Exceptions\OrderTeamException;
use Illuminate\Validation\ValidationException;
use HiEvents\Exceptions\ResourceConflictException;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Http\Request\Order\CompleteOrderRequest;
use HiEvents\Resources\Order\OrderResourcePublic;
use HiEvents\Services\Application\Handlers\Order\CompleteOrderHandler;
use HiEvents\Services\Application\Handlers\Order\DTO\CompleteOrderDTO;
use HiEvents\Services\Application\Handlers\Order\DTO\CompleteOrderOrderDTO;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class CompleteOrderActionPublic extends BaseAction
{
    public function __construct(private readonly CompleteOrderHandler $orderService)
    {
    }

    public function __invoke(CompleteOrderRequest $request, int $eventId, string $orderShortId): JsonResponse
    {
        try {
            $order = $this->orderService->handle($orderShortId, CompleteOrderDTO::fromArray([
                'order' => CompleteOrderOrderDTO::fromArray([
                    'first_name' => $request->validated('order.first_name'),
                    'last_name' => $request->validated('order.last_name'),
                    'email' => $request->validated('order.email'),
                    'address' => $request->validated('order.address'),
                    'questions' => $request->has('order.questions')
                        ? $request->input('order.questions')
                        : null,
                    'opted_into_marketing' => $request->boolean('order.opted_into_marketing'),
                    'day_licence_acknowledged' => $request->boolean('order.day_licence_acknowledged'),
                ]),
                'products' => $request->input('products'),
                'event_id' => $eventId,
                // Behind Cloudflare, the only way in, the proxies hide the visitor's address from ip().
                'ip_address' => $request->header('CF-Connecting-IP') ?: $request->ip(),
            ]));
        } catch (ResourceConflictException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_CONFLICT);
        } catch (OrderTeamException $e) {
            throw ValidationException::withMessages(['products.' . $e->productIndex . '.team' => $e->getMessage()]);
        }

        return $this->resourceResponse(OrderResourcePublic::class, $order);
    }
}
