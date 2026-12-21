import {useMutation, useQueryClient} from "@tanstack/react-query";
import {IdParam} from "../types.ts";
import {eventsSettingsClient} from "../api/event-settings.client.ts";
import {GET_EVENT_SETTINGS_QUERY_KEY} from "../queries/useGetEventSettings.ts";

export const useSetEventDayLicence = () => {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: ({eventId, enabled}: {
            eventId: IdParam,
            enabled: boolean,
        }) => eventsSettingsClient.setDayLicence(eventId, enabled),

        onSuccess: (_, variables) => {
            queryClient.invalidateQueries({
                queryKey: [GET_EVENT_SETTINGS_QUERY_KEY, variables.eventId]
            });
        }
    });
}
