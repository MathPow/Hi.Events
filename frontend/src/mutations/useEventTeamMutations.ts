import {useMutation, useQueryClient} from "@tanstack/react-query";
import {IdParam} from "../types.ts";
import {teamClient} from "../api/team.client.ts";
import {GET_EVENT_TEAMS_QUERY_KEY} from "../queries/useGetEventTeams.ts";

export const useRenameTeam = (eventId: IdParam) => {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: ({teamId, name}: { teamId: number; name: string }) => teamClient.rename(eventId, teamId, name),
        onSuccess: () => queryClient.invalidateQueries({queryKey: [GET_EVENT_TEAMS_QUERY_KEY, eventId]}),
    });
};

export const useDeleteTeam = (eventId: IdParam) => {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: (teamId: number) => teamClient.remove(eventId, teamId),
        onSuccess: () => queryClient.invalidateQueries({queryKey: [GET_EVENT_TEAMS_QUERY_KEY, eventId]}),
    });
};

export const useRemoveTeamMember = (eventId: IdParam) => {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: ({teamId, attendeeId}: { teamId: number; attendeeId: number }) => teamClient.removeMember(eventId, teamId, attendeeId),
        onSuccess: () => queryClient.invalidateQueries({queryKey: [GET_EVENT_TEAMS_QUERY_KEY, eventId]}),
    });
};
