import {publicApi} from "./public-client.ts";
import {getConfig} from "../utilites/config.ts";
import {
    GenericDataResponse,
    GenericPaginatedResponse,
    IdParam,
    Order,
    OrderDepositStatus,
    QueryFilters,
    StripePaymentIntent
} from "../types.ts";
import {api} from "./client.ts";
import {queryParamsHelper} from "../utilites/queryParamsHelper.ts";

export interface OrderDetails {
    first_name: string,
    last_name: string,
    email: string,
}

export interface AttendeeDetails extends OrderDetails {
    product_id: number,
}

export interface FinaliseOrderPayload {
    order: OrderDetails,
    attendees: AttendeeDetails[],
}

export interface EditOrderPayload {
    first_name: string,
    last_name: string,
    email: string,
    notes: string,
}

export interface ProductPriceQuantityFormValue {
    price?: number,
    quantity: number,
    price_id: number,
}

export interface ProductFormValue {
    product_id: number,
    quantities: ProductPriceQuantityFormValue[],
}

export interface ProductFormPayload {
    products?: ProductFormValue[],
    promo_code: string | null,
    affiliate_code?: string | null,
    session_identifier?: string,
}

export interface RefundOrderPayload {
    amount: number;
    notify_buyer: boolean;
    cancel_order: boolean;
}

export interface UpdateOrderDepositRequest {
    status: OrderDepositStatus;
    retained_amount?: number | null;
    note?: string | null;
    notify?: boolean;
}

export interface SplitDepositRetentionRequest {
    amount: number;
    note: string;
    order_ids: IdParam[];
    notify?: boolean;
}

export const orderClient = {
    all: async (eventId: IdParam, pagination: QueryFilters) => {
        const response = await api.get<GenericPaginatedResponse<Order>>(
            `events/${eventId}/orders` + queryParamsHelper.buildQueryString(pagination),
        );
        return response.data;
    },

    findByID: async (eventId: IdParam, orderId: IdParam) => {
        const response = await api.get<GenericDataResponse<Order>>(`events/${eventId}/orders/${orderId}`);
        return response.data;
    },

    refund: async (eventId: IdParam, orderId: IdParam, refundPayload: RefundOrderPayload) => {
        const response = await api.post<GenericDataResponse<Order>>('events/' + eventId + '/orders/' + orderId + '/refund', refundPayload);
        return response.data;
    },

    resendConfirmation: async (eventId: IdParam, orderId: IdParam) => {
        const response = await api.post<GenericDataResponse<Order>>('events/' + eventId + '/orders/' + orderId + '/resend_confirmation');
        return response.data;
    },

    cancel: async (eventId: IdParam, orderId: IdParam, refund?: boolean) => {
        const response = await api.post<GenericDataResponse<Order>>('events/' + eventId + '/orders/' + orderId + '/cancel', {
            refund: refund ?? false
        });
        return response.data;
    },

    exportOrders: async (eventId: IdParam): Promise<Blob> => {
        const response = await api.post(`events/${eventId}/orders/export`, {}, {
            responseType: 'blob',
        });

        return new Blob([response.data]);
    },

    deposits: async (eventId: IdParam) => {
        const response = await api.get<GenericDataResponse<Order[]>>(`events/${eventId}/deposits`);
        return response.data;
    },

    updateDeposit: async (eventId: IdParam, orderId: IdParam, payload: UpdateOrderDepositRequest) => {
        const response = await api.put<GenericDataResponse<Order>>(`events/${eventId}/orders/${orderId}/deposit`, payload);
        return response.data;
    },

    splitDepositRetention: async (eventId: IdParam, payload: SplitDepositRetentionRequest) => {
        const response = await api.post<GenericDataResponse<Order[]>>(`events/${eventId}/deposits/split`, payload);
        return response.data;
    },

    markAsPaid: async (eventId: IdParam, orderId: IdParam) => {
        const response = await api.post<GenericDataResponse<Order>>('events/' + eventId + '/orders/' + orderId + '/mark-as-paid');
        return response.data;
    },

    downloadInvoice: async (eventId: IdParam, orderId: IdParam): Promise<Blob> => {
        const response = await api.get(`events/${eventId}/orders/${orderId}/invoice`, {
            responseType: 'blob',
        });

        return new Blob([response.data]);
    },

    downloadDonationReceipt: async (eventId: IdParam, orderId: IdParam): Promise<Blob> => {
        const response = await api.get(`events/${eventId}/orders/${orderId}/donation-receipt`, {
            responseType: 'blob',
        });

        return new Blob([response.data]);
    },

    editOrder: async (eventId: IdParam, orderId: IdParam, payload: EditOrderPayload) => {
        const response = await api.put<GenericDataResponse<Order>>(`events/${eventId}/orders/${orderId}`, payload);
        return response.data;
    }
}

export const orderClientPublic = {
    create: async (eventId: number, createOrderPayload: ProductFormPayload) => {
        const response = await publicApi.post<GenericDataResponse<Order>>('events/' + eventId + '/order', createOrderPayload);
        return response.data;
    },

    findByShortId: async (
        eventId: number,
        orderShortId: string,
        includes: string[] = [],
        sessionIdentifier?: string
    ) => {
        const query = new URLSearchParams();
        if (includes.length > 0) {
            query.append("include", includes.join(","));
        }
        if (sessionIdentifier) {
            query.append("session_identifier", sessionIdentifier);
        }

        const response = await publicApi.get<GenericDataResponse<Order>>(
            `events/${eventId}/order/${orderShortId}?${query.toString()}`
        );

        return response.data;
    },

    findOrderStripePaymentIntent: async (eventId: number, orderShortId: string) => {
        return await publicApi.get<StripePaymentIntent>(`events/${eventId}/order/${orderShortId}/stripe/payment_intent`);
    },

    createStripePaymentIntent: async (eventId: number, orderShortId: string) => {
        const response = await publicApi.post<{
            client_secret: string,
            account_id?: string,
            public_key: string,
            stripe_platform?: string,
        }>(`events/${eventId}/order/${orderShortId}/stripe/payment_intent`);
        return response.data;
    },

    finaliseOrder: async (
        eventId: number,
        orderShortId: string,
        payload: FinaliseOrderPayload
    ) => {
        const response = await publicApi.put<GenericDataResponse<Order>>(`events/${eventId}/order/${orderShortId}`, payload);
        return response.data;
    },

    transitionToOfflinePayment: async (eventId: IdParam, orderShortId: IdParam) => {
        const response = await publicApi.post<GenericDataResponse<Order>>(`events/${eventId}/order/${orderShortId}/await-offline-payment`);
        return response.data;
    },

    downloadInvoice: async (eventId: IdParam, orderShortId: IdParam): Promise<Blob> => {
        const response = await publicApi.get(`events/${eventId}/order/${orderShortId}/invoice`, {
            responseType: 'blob',
        });

        return new Blob([response.data]);
    },

    setPlatformContribution: async (eventId: IdParam, orderShortId: IdParam, amount: number) => {
        const response = await publicApi.patch<GenericDataResponse<Order>>(
            `events/${eventId}/order/${orderShortId}/platform-contribution`,
            {platform_contribution: amount},
        );
        return response.data;
    },

    downloadDonationReceipt: async (eventId: IdParam, orderShortId: IdParam): Promise<Blob> => {
        const response = await publicApi.get(`events/${eventId}/order/${orderShortId}/donation-receipt`, {
            responseType: 'blob',
        });

        return new Blob([response.data]);
    },

    applyPromoCode: async (eventId: IdParam, orderShortId: IdParam, promoCode: string | null) => {
        const response = await publicApi.post<GenericDataResponse<Order>>(
            `events/${eventId}/order/${orderShortId}/promo-code`,
            {promo_code: promoCode},
        );
        return response.data;
    },

    // La merch ajoutee a la caisse: la quantite voulue pour ce prix (0 la retire). Le
    // session_identifier de l'adresse, s'il y est, prouve que c'est le navigateur de la reservation.
    setProductQuantity: async (eventId: IdParam, orderShortId: IdParam, data: {
        product_id: IdParam,
        product_price_id: IdParam,
        quantity: number,
    }, sessionIdentifier?: string | null) => {
        const query = sessionIdentifier ? `?session_identifier=${encodeURIComponent(sessionIdentifier)}` : '';
        const response = await publicApi.put<GenericDataResponse<Order>>(
            `events/${eventId}/order/${orderShortId}/products${query}`,
            data,
        );
        return response.data;
    },

    abandonOrder: async (eventId: IdParam, orderShortId: IdParam) => {
        const response = await publicApi.post<GenericDataResponse<Order>>(`events/${eventId}/order/${orderShortId}/abandon`);
        return response.data;
    },

    // The .pkpass is opened by Safari itself (the « Add » sheet of Apple Wallet): a plain link.
    appleWalletPassUrl: (eventId: IdParam, orderShortId: IdParam): string =>
        `${getConfig('VITE_API_URL_CLIENT')}/public/events/${eventId}/order/${orderShortId}/wallet/apple`,

    // One ticket alone, from its own link.
    attendeeAppleWalletPassUrl: (eventId: IdParam, attendeeShortId: IdParam): string =>
        `${getConfig('VITE_API_URL_CLIENT')}/public/events/${eventId}/attendees/${attendeeShortId}/wallet/apple`,

    getGoogleWalletSaveUrl: async (eventId: IdParam, orderShortId: IdParam): Promise<string> => {
        const response = await publicApi.get<{ save_url: string }>(`events/${eventId}/order/${orderShortId}/wallet/google`);
        return response.data.save_url;
    },
}
