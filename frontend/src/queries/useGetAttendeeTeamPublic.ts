import {useQuery} from "@tanstack/react-query";
import {IdParam} from "../types.ts";
import {teamClientPublic} from "../api/team.client.ts";

export const GET_ATTENDEE_TEAM_PUBLIC_QUERY_KEY = 'getAttendeeTeamPublic';

export const useGetAttendeeTeamPublic = (eventId: IdParam, attendeeShortId: string | undefined) => {
    return useQuery({
        queryKey: [GET_ATTENDEE_TEAM_PUBLIC_QUERY_KEY, eventId, attendeeShortId],
        queryFn: async () => (await teamClientPublic.get(eventId, attendeeShortId!)).data,
        enabled: !!eventId && !!attendeeShortId,
        refetchOnWindowFocus: true,
        retry: false,
    });
};
