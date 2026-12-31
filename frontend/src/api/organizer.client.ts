import {api} from "./client";
import {
    Event,
    GenericDataResponse,
    GenericPaginatedResponse,
    IdParam,
    Order,
    Organizer,
    OrganizerAchievementProgress,
    OrganizerSettings,
    OrganizerStats,
    QueryFilters,
} from "../types";
import {queryParamsHelper} from "../utilites/queryParamsHelper.ts";
import {publicApi} from "./public-client.ts";

export interface OrganizerStripeConnection {
    stripe_account_id: string | null;
    is_connected: boolean;
    is_setup_complete: boolean;
    connect_url: string | null;
}


// The cards of default values for new events, « Valeurs par défaut des événements » and « Frais de billetterie ».
export type OrganizerDefaultsGroup = 'EVENT_DEFAULTS' | 'FEES';

export interface SuggestedPlace {
    venue: string | null;
    address: string | null;
    city: string | null;
    postal: string | null;
}

export interface SuggestedProduct {
    title: string;
    price: number | null;
    description: string | null;
}

// The next event the pages announce, or the latest one moved to next year: a draft to check.
export interface SuggestedEvent {
    title: string;
    category: string;
    // Local wall clock, « 2027-11-20 11:00 ».
    start: string;
    end: string | null;
    moved_to_next_year: boolean;
    location: SuggestedPlace | null;
    description: string | null;
    tickets: SuggestedProduct[];
    options: SuggestedProduct[];
}

// What « Ma page » could take from up to three of the organizer's pages (images as data: URLs).
export interface OrganizerPageSuggestion {
    source_url: string;
    source: 'website' | 'instagram' | 'platform';
    platform: string | null;
    name: string | null;
    description: string | null;
    accent: string | null;
    logo: string | null;
    cover: string | null;
    social_links: { platform: string, handle: string }[];
    faqs: { question: string, answer: string }[];
    written_by_assistant: boolean;
    limited: boolean;
    website_url: string | null;
    location: SuggestedPlace | null;
    event: SuggestedEvent | null;
    skipped: { url: string, reason: string }[];
    instagram_refused: boolean;
}

export const organizerClient = {
    applyDefaultsToEvents: async (organizerId: IdParam, group: OrganizerDefaultsGroup) => {
        const response = await api.post<GenericDataResponse<{ updated_count: number }>>(`organizers/${organizerId}/settings/apply-to-events`, {group});
        return response.data;
    },

    importPage: async (organizerId: IdParam, urls: string[], texts: boolean = true) => {
        const response = await api.post<OrganizerPageSuggestion>(`organizers/${organizerId}/page-import`, {urls, texts});
        return response.data;
    },

    getStripeConnection: async (organizerId: IdParam, refresh: boolean = false) => {
        const response = await api.get<GenericDataResponse<OrganizerStripeConnection>>(
            `organizers/${organizerId}/stripe${refresh ? '?refresh=1' : ''}`
        );
        return response.data;
    },

    connectStripe: async (organizerId: IdParam) => {
        const response = await api.post<GenericDataResponse<OrganizerStripeConnection>>(
            `organizers/${organizerId}/stripe/connect`
        );
        return response.data;
    },

    disconnectStripe: async (organizerId: IdParam) => {
        const response = await api.delete(`organizers/${organizerId}/stripe`);
        return response.data;
    },

    create: async (organizer: Partial<Organizer>) => {
        const response = await api.post<GenericDataResponse<Organizer>>('organizers', organizer);
        return response.data;
    },

    all: async () => {
        const response = await api.get<GenericPaginatedResponse<Organizer>>('organizers');
        return response.data;
    },

    update: async (organizerId: IdParam, organizer: Partial<Organizer>) => {
        const response = await api.post<GenericDataResponse<Organizer>>('organizers/' + organizerId, organizer);
        return response.data;
    },

    findByID: async (organizerId: IdParam) => {
        const response = await api.get<GenericDataResponse<Organizer>>('organizers/' + organizerId);
        return response.data;
    },

    delete: async (organizerId: IdParam) => {
        const response = await api.delete('organizers/' + organizerId);
        return response.data;
    },

    getDeletionStatus: async (organizerId: IdParam) => {
        const response = await api.get<GenericDataResponse<{ can_delete: boolean; reason?: string }>>('organizers/' + organizerId + '/deletion-status');
        return response.data;
    },

    updateStatus: async (organizerId: IdParam, status: string) => {
        const response = await api.put<GenericDataResponse<Organizer>>('organizers/' + organizerId + '/status', {
            status
        });
        return response.data;
    },

    findEventsByOrganizerId: async (organizerId: IdParam, pagination: QueryFilters) => {
        const response = await api.get<GenericPaginatedResponse<Event>>(
            'organizers/' + organizerId + '/events' + queryParamsHelper.buildQueryString(pagination)
        );
        return response.data;
    },

    getOrganizerStats: async (organizerId: IdParam, currencyCode: string, periodDays?: number | null) => {
        const period = periodDays ? '&period_days=' + periodDays : '';
        const response = await api.get<GenericDataResponse<OrganizerStats>>('organizers/' + organizerId + '/stats?currency_code=' + currencyCode + period);
        return response.data;
    },

    getAchievements: async (organizerId: IdParam) => {
        const response = await api.get<GenericDataResponse<OrganizerAchievementProgress[]>>(`organizers/${organizerId}/achievements`);
        return response.data;
    },

    markAchievementsSeen: async (organizerId: IdParam) => {
        await api.post(`organizers/${organizerId}/achievements/seen`);
    },

    getOrganizerOrders: async (organizerId: IdParam, pagination: QueryFilters) => {
        const response = await api.get<GenericPaginatedResponse<Order>>(
            `organizers/${organizerId}/orders` + queryParamsHelper.buildQueryString(pagination),
        );
        return response.data;
    },

    // « Exporter (CSV) » of the Commandes page: the same search and filters as the list.
    exportOrganizerOrders: async (organizerId: IdParam, filters: QueryFilters): Promise<Blob> => {
        const response = await api.get(
            `organizers/${organizerId}/orders/export` + queryParamsHelper.buildQueryString(filters),
            {responseType: 'blob'},
        );
        return new Blob([response.data], {type: 'text/csv'});
    },

    getOrganizerReport: async (
        organizerId: IdParam,
        reportType: string,
        startDate?: string | null,
        endDate?: string | null,
        currency?: string | null,
        eventId?: IdParam | null,
        page?: number,
        perPage?: number
    ) => {
        const params = new URLSearchParams();
        if (startDate) params.append('start_date', startDate);
        if (endDate) params.append('end_date', endDate);
        if (currency) params.append('currency', currency);
        if (eventId) params.append('event_id', String(eventId));
        if (page) params.append('page', String(page));
        if (perPage) params.append('per_page', String(perPage));

        const queryString = params.toString() ? `?${params.toString()}` : '';
        const response = await api.get<{
            data: any[];
            pagination?: {
                total: number;
                page: number;
                per_page: number;
                last_page: number;
            };
        }>(
            `organizers/${organizerId}/reports/${reportType}${queryString}`
        );
        return response.data;
    },

    exportOrganizerReport: async (
        organizerId: IdParam,
        reportType: string,
        startDate?: string | null,
        endDate?: string | null,
        currency?: string | null,
        eventId?: IdParam | null
    ): Promise<Blob> => {
        const params = new URLSearchParams();
        if (startDate) params.append('start_date', startDate);
        if (endDate) params.append('end_date', endDate);
        if (currency) params.append('currency', currency);
        if (eventId) params.append('event_id', String(eventId));

        const queryString = params.toString() ? `?${params.toString()}` : '';
        const response = await api.get(
            `organizers/${organizerId}/reports/${reportType}/export${queryString}`,
            { responseType: 'blob' }
        );

        return new Blob([response.data]);
    },
}

export const organizerPublicClient = {
    findByID: async (organizerId: IdParam) => {
        const response = await publicApi.get<GenericDataResponse<Organizer>>('organizers/' + organizerId);
        return response.data;
    },

    findEventsByOrganizerId: async (organizerId: IdParam, pagination: QueryFilters) => {
        const response = await publicApi.get<GenericPaginatedResponse<Event>>(
            'organizers/' + organizerId + '/events' + queryParamsHelper.buildQueryString(pagination)
        );
        return response.data;
    },

    getEvents: async (organizerId: IdParam, pagination: QueryFilters) => {
        const response = await publicApi.get<GenericPaginatedResponse<Event>>(
            'organizers/' + organizerId + '/events' + queryParamsHelper.buildQueryString(pagination)
        );
        return response.data;
    },

    contactOrganizer: async (organizerId: IdParam, contactData: {
        name: string;
        email: string;
        message: string;
        // La page d'evenement d'ou le message part: rappelee dans la boite de reception.
        event_id?: IdParam;
    }) => {
        const response = await publicApi.post<GenericDataResponse<any>>(
            `organizers/${organizerId}/contact`, 
            contactData
        );
        return response.data;
    },
}

export const organizerSettingsClient = {
    partialUpdate: async (organizerId: IdParam, settings: Partial<OrganizerSettings>) => {
        const response = await api.patch<GenericDataResponse<OrganizerSettings>>('organizers/' + organizerId + '/settings', settings);
        return response.data;
    },

    all: async (organizerId: IdParam) => {
        const response = await api.get<GenericDataResponse<OrganizerSettings>>('organizers/' + organizerId + '/settings');
        return response.data;
    },
}
