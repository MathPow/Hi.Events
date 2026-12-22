import {useQuery} from "@tanstack/react-query";
import {DayLicenceSummary, IdParam} from "../types.ts";
import {eventsSettingsClient} from "../api/event-settings.client.ts";

export const GET_DAY_LICENCE_SUMMARY_QUERY_KEY = 'getDayLicenceSummary';

export const useGetDayLicenceSummary = (eventId: IdParam, enabled: boolean) => useQuery<DayLicenceSummary>({
    queryKey: [GET_DAY_LICENCE_SUMMARY_QUERY_KEY, eventId],
    queryFn: () => eventsSettingsClient.getDayLicenceSummary(eventId),
    enabled,
});
