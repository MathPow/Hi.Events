import {useQuery} from "@tanstack/react-query";
import {IdParam} from "../types.ts";
import {teamClient} from "../api/team.client.ts";

export const GET_EVENT_TEAMS_QUERY_KEY = 'getEventTeams';

export const useGetEventTeams = (eventId: IdParam) => {
    return useQuery({
        queryKey: [GET_EVENT_TEAMS_QUERY_KEY, eventId],
        queryFn: async () => (await teamClient.all(eventId)).data,
        enabled: !!eventId,
    });
};
