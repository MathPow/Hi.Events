import {api} from "./client.ts";
import {publicApi} from "./public-client.ts";
import {GenericDataResponse, IdParam} from "../types.ts";

// The teams of a ticket offered in teams: a free team (each runs their own race under its name) or a
// relay (one leg per member). Each member buys their own ticket, then creates or joins the team.

export type TeamType = 'TEAM' | 'RELAY';

export interface TeamMemberPublic {
    id: number;
    // First name and initial of the last name.
    name: string;
    team_leg: number | null;
    is_captain: boolean;
    is_you?: boolean;
}

export interface TeamPublic {
    id: number;
    name: string;
    members_count: number;
    spots_left: number | null;
    invite_code: string;
    is_captain: boolean;
    members: TeamMemberPublic[];
}

export interface AttendeeTeamPublic {
    team_type: TeamType | null;
    team_size: number | null;
    product_title: string;
    team: TeamPublic | null;
}

export interface TeamInvite {
    id: number;
    name: string;
    members_count: number;
    spots_left: number | null;
    team_type: TeamType | null;
    team_size: number | null;
    product_id: number;
    product_title: string | null;
    event_id: number;
    event_title: string;
    members: TeamMemberPublic[];
}

export interface TeamMember {
    id: number;
    public_id: string;
    first_name: string;
    last_name: string;
    email: string;
    team_leg: number | null;
    status: string;
}

export interface Team {
    id: number;
    name: string;
    invite_code: string;
    product_id: number;
    product_title: string | null;
    team_type: TeamType | null;
    team_size: number | null;
    captain_attendee_id: number | null;
    created_at: string;
    members: TeamMember[];
}

export const teamClient = {
    all: async (eventId: IdParam) => {
        const response = await api.get<GenericDataResponse<Team[]>>(`events/${eventId}/teams`);
        return response.data;
    },
    rename: async (eventId: IdParam, teamId: IdParam, name: string) => {
        const response = await api.put<GenericDataResponse<Team>>(`events/${eventId}/teams/${teamId}`, {name});
        return response.data;
    },
    remove: async (eventId: IdParam, teamId: IdParam) => {
        await api.delete(`events/${eventId}/teams/${teamId}`);
    },
    removeMember: async (eventId: IdParam, teamId: IdParam, attendeeId: IdParam) => {
        await api.delete(`events/${eventId}/teams/${teamId}/members/${attendeeId}`);
    },
};

const attendeeTeamPath = (eventId: IdParam, attendeeShortId: string) => `events/${eventId}/attendees/${attendeeShortId}/team`;

export const teamClientPublic = {
    get: async (eventId: IdParam, attendeeShortId: string) => {
        const response = await publicApi.get<GenericDataResponse<AttendeeTeamPublic>>(attendeeTeamPath(eventId, attendeeShortId));
        return response.data;
    },
    create: async (eventId: IdParam, attendeeShortId: string, name: string) => {
        const response = await publicApi.post<GenericDataResponse<AttendeeTeamPublic>>(attendeeTeamPath(eventId, attendeeShortId), {name});
        return response.data;
    },
    rename: async (eventId: IdParam, attendeeShortId: string, name: string) => {
        const response = await publicApi.put<GenericDataResponse<AttendeeTeamPublic>>(attendeeTeamPath(eventId, attendeeShortId), {name});
        return response.data;
    },
    join: async (eventId: IdParam, attendeeShortId: string, inviteCode: string) => {
        const response = await publicApi.post<GenericDataResponse<AttendeeTeamPublic>>(`${attendeeTeamPath(eventId, attendeeShortId)}/join`, {invite_code: inviteCode});
        return response.data;
    },
    setLeg: async (eventId: IdParam, attendeeShortId: string, leg: number) => {
        const response = await publicApi.put<GenericDataResponse<AttendeeTeamPublic>>(`${attendeeTeamPath(eventId, attendeeShortId)}/leg`, {leg});
        return response.data;
    },
    leave: async (eventId: IdParam, attendeeShortId: string) => {
        const response = await publicApi.delete<GenericDataResponse<AttendeeTeamPublic>>(attendeeTeamPath(eventId, attendeeShortId));
        return response.data;
    },
    removeMember: async (eventId: IdParam, attendeeShortId: string, memberId: number) => {
        const response = await publicApi.delete<GenericDataResponse<AttendeeTeamPublic>>(`${attendeeTeamPath(eventId, attendeeShortId)}/members/${memberId}`);
        return response.data;
    },
    invite: async (eventId: IdParam, inviteCode: string) => {
        const response = await publicApi.get<GenericDataResponse<TeamInvite>>(`events/${eventId}/teams/invite/${encodeURIComponent(inviteCode)}`);
        return response.data;
    },
};

export const teamInvitePath = (eventId: IdParam, inviteCode: string) => `/equipe/${eventId}/${inviteCode}`;

// The code of the invite link opened before buying, offered on the ticket afterwards.
const pendingInviteKey = (eventId: IdParam) => `dehors-team-invite-${eventId}`;

export const rememberTeamInvite = (eventId: IdParam, inviteCode: string) => {
    try {
        window.localStorage.setItem(pendingInviteKey(eventId), inviteCode);
    } catch {
        // Private browsing: the participant pastes the code instead.
    }
};

export const pendingTeamInvite = (eventId: IdParam): string | null => {
    try {
        return typeof window === 'undefined' ? null : window.localStorage.getItem(pendingInviteKey(eventId));
    } catch {
        return null;
    }
};

export const forgetTeamInvite = (eventId: IdParam) => {
    try {
        window.localStorage.removeItem(pendingInviteKey(eventId));
    } catch {
        // Nothing to forget.
    }
};
