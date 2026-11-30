import {useQuery} from "@tanstack/react-query";
import {IdParam} from "../types.ts";
import {teamClientPublic} from "../api/team.client.ts";

export const GET_TEAM_INVITE_PUBLIC_QUERY_KEY = 'getTeamInvitePublic';

export const useGetTeamInvitePublic = (eventId: IdParam, inviteCode: string | undefined) => {
    return useQuery({
        queryKey: [GET_TEAM_INVITE_PUBLIC_QUERY_KEY, eventId, inviteCode],
        queryFn: async () => (await teamClientPublic.invite(eventId, inviteCode!)).data,
        enabled: !!eventId && !!inviteCode,
        retry: false,
    });
};
