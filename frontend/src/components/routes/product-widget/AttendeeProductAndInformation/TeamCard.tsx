import {useEffect, useState} from "react";
import {plural, t} from "@lingui/macro";
import {useSearchParams} from "react-router";
import {ActionIcon, CopyButton, Select, TextInput} from "@mantine/core";
import {useForm} from "@mantine/form";
import {IconUsersGroup, IconX} from "@tabler/icons-react";
import {IdParam} from "../../../../types.ts";
import {AttendeeTeamPublic, forgetTeamInvite, pendingTeamInvite, TeamPublic, teamInvitePath} from "../../../../api/team.client.ts";
import {useGetAttendeeTeamPublic} from "../../../../queries/useGetAttendeeTeamPublic.ts";
import {AttendeeTeamChange, useChangeAttendeeTeam} from "../../../../mutations/useAttendeeTeamMutations.ts";
import {useFormErrorResponseHandler} from "../../../../hooks/useFormErrorResponseHandler.tsx";
import {showError, showSuccess} from "../../../../utilites/notifications.tsx";
import {getConfig} from "../../../../utilites/config.ts";
import print from "../PrintOrder/PrintOrder.module.scss";
import classes from './AttendeeProductAndInformation.module.scss';
import {CardButton} from "./CardButton.tsx";

const errorMessage = (error: any): string =>
    Object.values(error?.response?.data?.errors ?? {}).flat()[0] as string
    ?? error?.response?.data?.message
    ?? t`Something went wrong. Please try again.`;

const inviteUrl = (eventId: IdParam, code: string) => {
    const origin = typeof window !== 'undefined' ? window.location.origin : getConfig('VITE_FRONTEND_URL');
    return `${origin}${teamInvitePath(eventId, code)}`;
};

interface TeamProps {
    eventId: IdParam;
    data: AttendeeTeamPublic;
    team: TeamPublic;
    busy: boolean;
    change: (change: AttendeeTeamChange, success?: string) => void;
}

// In the team: its members, the link for the others, the relay leg, and the way out.
const MyTeam = ({eventId, data, team, busy, change}: TeamProps) => {
    const [renaming, setRenaming] = useState(false);
    const [name, setName] = useState(team.name);
    const isRelay = data.team_type === 'RELAY';
    const me = team.members.find(member => member.is_you);
    const link = inviteUrl(eventId, team.invite_code);

    const legs = Array.from({length: data.team_size ?? 0}, (_, index) => {
        const leg = index + 1;
        const holder = team.members.find(member => member.team_leg === leg && !member.is_you);
        const legLabel = t`Leg ${leg}`;
        return {value: String(leg), label: holder ? `${legLabel} · ${holder.name}` : legLabel};
    });

    const spots = team.spots_left;
    const remaining = spots ?? 0;
    const membersCount = team.members_count;
    const teamName = team.name;
    const inviteCode = team.invite_code;
    const spotsLine = spots === null
        ? t`${membersCount} members`
        : spots === 0 ? t`The team is complete.` : plural(remaining, {one: '# spot left', other: '# spots left'});

    return (
        <>
            {renaming ? (
                <div className={classes.teamRename}>
                    <TextInput value={name} maxLength={80} onChange={(event) => setName(event.currentTarget.value)} aria-label={t`Team name`}/>
                    <CardButton loading={busy} onClick={() => change({action: 'rename', name}, t`Team renamed.`)}>{t`Save`}</CardButton>
                    <CardButton variant="link" onClick={() => setRenaming(false)}>{t`Cancel`}</CardButton>
                </div>
            ) : (
                <p className={classes.teamName}>
                    <IconUsersGroup size={20} stroke={1.75} aria-hidden/>
                    <strong>{team.name}</strong>
                    {team.is_captain && (
                        <button type="button" className={classes.teamLink} onClick={() => {
                            setName(team.name);
                            setRenaming(true);
                        }}>{t`Rename`}</button>
                    )}
                </p>
            )}
            <p className={classes.teamSpots}>{spotsLine}</p>

            <ul className={classes.teamMembers}>
                {team.members.map(member => {
                    const memberName = member.name;
                    return (
                    <li key={member.id}>
                        {isRelay && <span className={classes.teamLeg}>{member.team_leg ?? '–'}</span>}
                        <span className={classes.teamMemberName}>
                            {member.name}
                            {member.is_you && <em> · {t`you`}</em>}
                            {member.is_captain && <em> · {t`captain`}</em>}
                        </span>
                        {team.is_captain && !member.is_you && (
                            <ActionIcon
                                variant="subtle"
                                color="gray"
                                aria-label={t`Remove from the team`}
                                onClick={() => {
                                    if (window.confirm(t`Remove ${memberName} from the team? Their ticket stays valid.`)) {
                                        change({action: 'removeMember', memberId: member.id}, t`Removed from the team.`);
                                    }
                                }}
                            >
                                <IconX size={16}/>
                            </ActionIcon>
                        )}
                    </li>
                    );
                })}
            </ul>

            {isRelay && me && (
                <Select
                    label={t`My leg`}
                    data={legs}
                    value={me.team_leg ? String(me.team_leg) : null}
                    allowDeselect={false}
                    disabled={busy}
                    onChange={(value) => value && change({action: 'leg', leg: Number(value)}, t`Leg saved.`)}
                    description={t`Choosing a leg someone already has swaps it with them.`}
                />
            )}

            {spots !== 0 && (
                <div className={classes.teamInvite}>
                    <p className={classes.liveHelp}>
                        {t`Send this link to your teammates. They buy their own ticket, then join the team.`}
                    </p>
                    <code className={classes.teamCode}>{link}</code>
                    <div className={classes.liveButtons}>
                        <CopyButton value={link}>
                            {({copied, copy}) => (
                                <CardButton onClick={copy}>{copied ? t`Link copied` : t`Copy the link`}</CardButton>
                            )}
                        </CopyButton>
                        <span className={classes.teamCodeHint}>{t`Code: ${inviteCode}`}</span>
                    </div>
                </div>
            )}

            <div className={classes.liveButtons}>
                <CardButton
                    variant="link"
                    loading={busy}
                    onClick={() => {
                        if (window.confirm(t`Leave ${teamName}? Your ticket stays valid.`)) {
                            change({action: 'leave'}, t`You left the team.`);
                        }
                    }}
                >
                    {t`Leave the team`}
                </CardButton>
            </div>
        </>
    );
};

/**
 * « Mon équipe » beside the ticket, for a ticket offered in teams: the participant creates the team
 * and sends its link, or joins the team of the link they received (kept from the invite page).
 */
export const TeamCard = ({eventId, attendeeShortId, holderName, className}: {
    eventId: IdParam,
    attendeeShortId: string,
    // On the confirmation of an order with several tickets: whose team this is.
    holderName?: string,
    className?: string,
}) => {
    const {data} = useGetAttendeeTeamPublic(eventId, attendeeShortId);
    const mutation = useChangeAttendeeTeam(eventId, attendeeShortId);
    const errorHandler = useFormErrorResponseHandler();
    const [searchParams] = useSearchParams();
    const joinForm = useForm({
        initialValues: {invite_code: ''},
        validate: {invite_code: (value) => value.trim() ? null : t`Enter the team code.`},
    });
    const createForm = useForm({
        initialValues: {name: ''},
        validate: {name: (value) => value.trim() ? null : t`Give your team a name.`},
    });

    // The code of the invite link: in the address (?equipe=) or kept from the invite page.
    useEffect(() => {
        const code = searchParams.get('equipe') ?? pendingTeamInvite(eventId);
        if (code && !joinForm.values.invite_code) {
            joinForm.setFieldValue('invite_code', code);
        }
    }, [eventId, searchParams]);

    if (!data?.team_type) {
        return null;
    }

    const change = (value: AttendeeTeamChange, success?: string) => mutation.mutate(value, {
        onSuccess: () => success && showSuccess(success),
        onError: (error) => showError(errorMessage(error)),
    });

    const join = ({invite_code}: { invite_code: string }) => mutation.mutate({action: 'join', inviteCode: invite_code}, {
        onSuccess: () => {
            forgetTeamInvite(eventId);
            showSuccess(t`Welcome to the team!`);
        },
        onError: (error) => errorHandler(joinForm, error),
    });

    const create = ({name}: { name: string }) => mutation.mutate({action: 'create', name}, {
        onSuccess: () => showSuccess(t`Your team is created. Send the link to your teammates.`),
        onError: (error) => errorHandler(createForm, error),
    });

    const size = data.team_size;
    const intro = data.team_type === 'RELAY'
        ? t`This ticket is for a relay of ${size} legs: each member has their own ticket and runs one leg.`
        : (size
            ? t`This ticket is for a team of up to ${size} members: each member has their own ticket.`
            : t`This ticket is for a team: each member has their own ticket and runs under the team's name.`);

    return (
        <section id="equipe" className={`${classes.routeCard} ${print.screenOnly} ${className ?? ''}`} data-rough>
            <h2 className={classes.routeTitle}>
                {data.team_type === 'RELAY' ? t`My relay team` : t`My team`}
                {holderName && <span className={classes.teamHolder}> · {holderName}</span>}
            </h2>

            {data.team ? (
                <MyTeam eventId={eventId} data={data} team={data.team} busy={mutation.isPending} change={change}/>
            ) : (
                <>
                    <p className={classes.routeIntro}>{intro}</p>
                    <form onSubmit={joinForm.onSubmit(join)} className={classes.liveForm}>
                        <TextInput
                            label={t`Join a team`}
                            description={t`Paste the link or the code the captain sent you.`}
                            placeholder="ABCD2345"
                            {...joinForm.getInputProps('invite_code')}
                            onChange={(event) => joinForm.setFieldValue('invite_code', event.currentTarget.value.split('/').pop() ?? '')}
                        />
                        <div className={classes.liveButtons}>
                            <CardButton type="submit" loading={mutation.isPending}>{t`Join`}</CardButton>
                        </div>
                    </form>
                    <p className={classes.teamOr}>{t`or`}</p>
                    <form onSubmit={createForm.onSubmit(create)} className={classes.liveForm}>
                        <TextInput
                            label={t`Create the team`}
                            description={t`You become its captain and get the link to send to the others.`}
                            placeholder={t`Team name`}
                            maxLength={80}
                            {...createForm.getInputProps('name')}
                        />
                        <div className={classes.liveButtons}>
                            <CardButton type="submit" loading={mutation.isPending}>{t`Create the team`}</CardButton>
                        </div>
                    </form>
                </>
            )}
        </section>
    );
};
