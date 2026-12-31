import {api} from "./client";
import {
    CheckInStats,
    Event,
    EventDuplicatePayload,
    EventStats,
    GenericDataResponse,
    GenericPaginatedResponse,
    IdParam,
    Image,
    ImageType,
    QueryFilters,
} from "../types";
import {publicApi} from "./public-client.ts";
import {queryParamsHelper} from "../utilites/queryParamsHelper.ts";

export const eventsClient = {
    create: async (event: Partial<Event>) => {
        const response = await api.post<GenericDataResponse<Event>>('events', event);
        return response.data;
    },

    all: async (pagination: QueryFilters) => {
        const response = await api.get<GenericPaginatedResponse<Event>>(
            'events' + queryParamsHelper.buildQueryString(pagination)
        );
        return response.data;
    },

    update: async (eventId: IdParam, event: Partial<Event>) => {
        const response = await api.put<GenericDataResponse<Event>>('events/' + eventId, event);
        return response.data;
    },

    findByID: async (eventId: IdParam) => {
        const response = await api.get<GenericDataResponse<Event>>('events/' + eventId);
        return response.data;
    },

    getEventStats: async (eventId: IdParam, dateRange?: string) => {
        const params = dateRange ? `?date_range=${dateRange}` : '';
        const response = await api.get<GenericDataResponse<EventStats>>('events/' + eventId + '/stats' + params);
        return response.data;
    },

    getEventCheckInStats: async (eventId: IdParam) => {
        const response = await api.get<GenericDataResponse<CheckInStats>>('events/' + eventId + '/check_in_stats');
        return response.data;
    },

    getEventImages: async (eventId: IdParam) => {
        const response = await api.get<GenericDataResponse<Image[]>>('events/' + eventId + '/images');
        return response.data;
    },

    uploadEventImage: async (eventId: IdParam, image: File, type: ImageType = 'EVENT_COVER') => {
        const formData = new FormData();
        formData.append('image', image);
        formData.append('type', type);
        const response = await api.post<GenericDataResponse<Image>>('events/' + eventId + '/images', formData, {
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        });
        return response.data;
    },

    // Every gallery photo of the event, in its new order.
    reorderEventGallery: async (eventId: IdParam, imageIds: IdParam[]) => {
        await api.put('events/' + eventId + '/images/order', {image_ids: imageIds});
    },

    deleteEventImage: async (eventId: IdParam, imageId: IdParam) => {
        const response = await api.delete<GenericDataResponse<Image>>('events/' + eventId + '/images/' + imageId);
        return response.data;
    },

    delete: async (eventId: IdParam) => {
        const response = await api.delete('events/' + eventId);
        return response.data;
    },

    getDeletionStatus: async (eventId: IdParam) => {
        const response = await api.get<GenericDataResponse<{ can_delete: boolean; reason?: string }>>('events/' + eventId + '/deletion-status');
        return response.data;
    },

    duplicate: async (eventId: IdParam, event: EventDuplicatePayload) => {
        const response = await api.post<GenericDataResponse<Event>>('events/' + eventId + '/duplicate', event);
        return response.data;
    },

    // « Répéter cet événement »: one copy per day (YYYY-MM-DD, event's time zone). meta.failed_date is
    // the day the creation stopped at, when one failed.
    repeat: async (eventId: IdParam, dates: string[]) => {
        const response = await api.post<GenericDataResponse<Event[]> & { meta: { failed_date: string | null } }>(
            'events/' + eventId + '/repeat',
            {dates},
        );
        return response.data;
    },

    updateEventStatus: async (eventId: IdParam, status: string) => {
        const response = await api.put<GenericDataResponse<Event>>('events/' + eventId + '/status', {
            status
        });
        return response.data;
    },

    getEventReport: async (eventId: IdParam, reportType: IdParam, startDate?: string, endDate?: string) => {
        const response = await api.get<GenericDataResponse<any>>('events/' + eventId + '/reports/' + reportType + '?start_date=' + startDate + '&end_date=' + endDate);
        return response.data;
    }
}

export const eventsClientPublic = {
    all: async () => {
        const response = await publicApi.get<GenericPaginatedResponse<Event>>('events');
        return response.data;
    },

    findByID: async (eventId: any, promoCode: null | string) => {
        const response = await publicApi.get<GenericDataResponse<Event>>('events/' + eventId + (promoCode ? '?promo_code=' + promoCode : ''));
        return response.data;
    },

    upcoming: async (perPage?: number) => {
        const response = await publicApi.get<GenericPaginatedResponse<Event>>('upcoming-events', {
            params: perPage ? {per_page: perPage} : undefined,
        });
        return response.data;
    },

    mapLocation: async (eventId: IdParam) => {
        const response = await publicApi.get<GenericDataResponse<EventMapLocation>>(`events/${eventId}/map-location`);
        return response.data;
    },
}

// Les coordonnees du lieu, pour la carte « Emplacement » (404 si le lieu est introuvable).
export interface EventMapLocation {
    latitude: number;
    longitude: number;
}
