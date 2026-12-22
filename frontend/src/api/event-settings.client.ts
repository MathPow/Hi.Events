import {api} from "./client";
import {DayLicenceSummary, Event, EventSettings, GenericDataResponse, IdParam,} from "../types";

export interface PlatformFeePreview {
    event_currency: string;
    fee_currency: string | null;
    fixed_fee_original: number;
    fixed_fee_converted: number;
    percentage_fee: number;
    sample_price: number;
    platform_fee: number;
    total: number;
    pass_processing_fee_to_buyer?: boolean;
    processing_fee_when_platform_fee_passed?: number;
    processing_fee_when_platform_fee_absorbed?: number;
    stripe_fee_percentage?: number;
    stripe_fee_fixed?: number;
}

export const eventsSettingsClient = {
    partialUpdate: async (eventId: IdParam, event: Partial<EventSettings>) => {
        const response = await api.patch<GenericDataResponse<Event>>('events/' + eventId + '/settings', event);
        return response.data;
    },

    setDayLicence: async (eventId: IdParam, enabled: boolean) => {
        const response = await api.put<GenericDataResponse<EventSettings>>('events/' + eventId + '/settings/day-licence', {enabled});
        return response.data;
    },

    getDayLicenceSummary: async (eventId: IdParam) => {
        const response = await api.get<GenericDataResponse<DayLicenceSummary>>('events/' + eventId + '/day-licences/summary');
        return response.data.data;
    },

    exportDayLicences: async (eventId: IdParam): Promise<Blob> => {
        const response = await api.post('events/' + eventId + '/day-licences/export', {}, {responseType: 'blob'});
        return new Blob([response.data]);
    },

    all: async (eventId: IdParam) => {
        const response = await api.get<GenericDataResponse<EventSettings>>('events/' + eventId + '/settings');
        return response.data;
    },

    getPlatformFeePreview: async (eventId: IdParam, price: number) => {
        const response = await api.get<GenericDataResponse<PlatformFeePreview>>('events/' + eventId + '/settings/platform-fee-preview', {
            params: { price }
        });
        return response.data.data;
    },
}
