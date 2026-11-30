import {useMutation, useQueryClient} from "@tanstack/react-query";
import {IdParam} from "../types.ts";
import {AttendeeTeamPublic, teamClientPublic} from "../api/team.client.ts";
import {GET_ATTENDEE_TEAM_PUBLIC_QUERY_KEY} from "../queries/useGetAttendeeTeamPublic.ts";

export type AttendeeTeamChange =
    | { action: 'create'; name: string }
    | { action: 'rename'; name: string }
    | { action: 'join'; inviteCode: string }
    | { action: 'leg'; leg: number }
    | { action: 'leave' }
    | { action: 'removeMember'; memberId: number };

const run = (eventId: IdParam, attendeeShortId: string, change: AttendeeTeamChange) => {
    switch (change.action) {
        case 'create':
            return teamClientPublic.create(eventId, attendeeShortId, change.name);
        case 'rename':
            return teamClientPublic.rename(eventId, attendeeShortId, change.name);
        case 'join':
            return teamClientPublic.join(eventId, attendeeShortId, change.inviteCode);
        case 'leg':
            return teamClientPublic.setLeg(eventId, attendeeShortId, change.leg);
        case 'leave':
            return teamClientPublic.leave(eventId, attendeeShortId);
        case 'removeMember':
            return teamClientPublic.removeMember(eventId, attendeeShortId, change.memberId);
    }
};

// Every change answers with the team as it now is.
export const useChangeAttendeeTeam = (eventId: IdParam, attendeeShortId: string) => {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: (change: AttendeeTeamChange) => run(eventId, attendeeShortId, change),
        onSuccess: ({data}) => {
            queryClient.setQueryData<AttendeeTeamPublic>([GET_ATTENDEE_TEAM_PUBLIC_QUERY_KEY, eventId, attendeeShortId], data);
        },
    });
};
