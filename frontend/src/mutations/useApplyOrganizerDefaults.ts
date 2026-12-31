import {useMutation, useQueryClient} from "@tanstack/react-query";
import {IdParam} from "../types.ts";
import {organizerClient, OrganizerDefaultsGroup} from "../api/organizer.client.ts";
import {GET_EVENT_SETTINGS_QUERY_KEY} from "../queries/useGetEventSettings.ts";

export const useApplyOrganizerDefaults = () => {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: ({organizerId, group}: { organizerId: IdParam, group: OrganizerDefaultsGroup }) =>
            organizerClient.applyDefaultsToEvents(organizerId, group),

        onSuccess: () => queryClient.invalidateQueries({queryKey: [GET_EVENT_SETTINGS_QUERY_KEY]}),
    });
};
