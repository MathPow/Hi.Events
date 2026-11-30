import {useMemo, useState} from "react";
import {useParams} from "react-router";
import {t} from "@lingui/macro";
import {ActionIcon, Button, Menu, Skeleton, TextInput} from "@mantine/core";
import {IconDots, IconUsersGroup, IconX} from "@tabler/icons-react";
import {Team, teamInvitePath} from "../../../../api/team.client.ts";
import {useGetEventTeams} from "../../../../queries/useGetEventTeams.ts";
import {useDeleteTeam, useRemoveTeamMember, useRenameTeam} from "../../../../mutations/useEventTeamMutations.ts";
import {showError, showSuccess} from "../../../../utilites/notifications.tsx";
import {CopyButton} from "../../../common/CopyButton";
import {Pill} from "../../../common/Pill";
import classes from "./Teams.module.scss";

type Filter = 'all' | 'incomplete' | 'complete';

const isComplete = (team: Team) => !!team.team_size && team.members.length >= team.team_size;

const TeamCard = ({eventId, team}: { eventId: string, team: Team }) => {
    const [renaming, setRenaming] = useState(false);
    const [name, setName] = useState(team.name);
    const rename = useRenameTeam(eventId);
    const remove = useDeleteTeam(eventId);
    const removeMember = useRemoveTeamMember(eventId);
    const isRelay = team.team_type === 'RELAY';
    const count = team.members.length;
    const size = team.team_size;
    const link = typeof window !== 'undefined' ? `${window.location.origin}${teamInvitePath(eventId, team.invite_code)}` : '';

    const teamName = team.name;

    const save = () => rename.mutate({teamId: team.id, name}, {
        onSuccess: () => {
            setRenaming(false);
            showSuccess(t`Team renamed.`);
        },
        onError: () => showError(t`Something went wrong. Please try again.`),
    });

    return (
        <article className={classes.team}>
            <header className={classes.teamHead}>
                {renaming ? (
                    <div className={classes.rename}>
                        <TextInput value={name} maxLength={80} onChange={(event) => setName(event.currentTarget.value)} aria-label={t`Team name`}/>
                        <Button size="xs" loading={rename.isPending} onClick={save}>{t`Save`}</Button>
                        <Button size="xs" variant="subtle" onClick={() => setRenaming(false)}>{t`Cancel`}</Button>
                    </div>
                ) : (
                    <div className={classes.teamTitle}>
                        <h3>{team.name}</h3>
                        <p>{team.product_title}</p>
                    </div>
                )}
                <span className={isComplete(team) ? classes.badgeDone : classes.badge}>
                    {size ? `${count} / ${size}` : count}
                </span>
                <Menu position="bottom-end" withinPortal>
                    <Menu.Target>
                        <ActionIcon variant="subtle" color="gray" aria-label={t`Actions`}><IconDots size={18}/></ActionIcon>
                    </Menu.Target>
                    <Menu.Dropdown>
                        <Menu.Item onClick={() => {
                            setName(team.name);
                            setRenaming(true);
                        }}>{t`Rename`}</Menu.Item>
                        <Menu.Item color="red" onClick={() => {
                            if (window.confirm(t`Delete the team ${teamName}? Its members keep their ticket, without a team.`)) {
                                remove.mutate(team.id, {
                                    onSuccess: () => showSuccess(t`Team deleted.`),
                                    onError: () => showError(t`Something went wrong. Please try again.`),
                                });
                            }
                        }}>{t`Delete the team`}</Menu.Item>
                    </Menu.Dropdown>
                </Menu>
            </header>

            <ul className={classes.members}>
                {team.members.map(member => {
                    const fullName = `${member.first_name} ${member.last_name}`.trim();
                    return (
                        <li key={member.id}>
                            {isRelay && <span className={classes.leg}>{member.team_leg ?? '–'}</span>}
                            <span className={classes.memberMain}>
                                <strong>
                                    {fullName}
                                    {member.id === team.captain_attendee_id && <em> · {t`captain`}</em>}
                                </strong>
                                <span>{member.email}</span>
                            </span>
                            <ActionIcon
                                variant="subtle"
                                color="gray"
                                aria-label={t`Remove from the team`}
                                onClick={() => {
                                    if (window.confirm(t`Remove ${fullName} from the team? Their ticket stays valid.`)) {
                                        removeMember.mutate({teamId: team.id, attendeeId: member.id}, {
                                            onSuccess: () => showSuccess(t`Removed from the team.`),
                                            onError: () => showError(t`Something went wrong. Please try again.`),
                                        });
                                    }
                                }}
                            >
                                <IconX size={16}/>
                            </ActionIcon>
                        </li>
                    );
                })}
            </ul>

            <footer className={classes.invite}>
                <span>{t`Invite link`}</span>
                <code>{team.invite_code}</code>
                <CopyButton value={link}/>
            </footer>
        </article>
    );
};

/**
 * « Équipes »: the teams of the tickets offered in teams or relay, the incomplete ones first in
 * mind (to write to them before the race). The column « Team » is also in the participants export.
 */
const Teams = () => {
    const {eventId} = useParams();
    const {data: teams, isLoading} = useGetEventTeams(eventId);
    const [filter, setFilter] = useState<Filter>('all');
    const [search, setSearch] = useState('');

    const incomplete = teams?.filter(team => !isComplete(team)).length ?? 0;
    const members = teams?.reduce((total, team) => total + team.members.length, 0) ?? 0;

    const shown = useMemo(() => {
        const query = search.trim().toLowerCase();
        return (teams ?? [])
            .filter(team => filter === 'all' || (filter === 'complete') === isComplete(team))
            .filter(team => !query
                || team.name.toLowerCase().includes(query)
                || team.members.some(member => `${member.first_name} ${member.last_name} ${member.email}`.toLowerCase().includes(query)));
    }, [teams, filter, search]);

    return (
        <div className={classes.page}>
            <header className={classes.header}>
                <h1 className={classes.title}>{t`Teams`}</h1>
                <p className={classes.subtitle}>
                    {t`Each member buys their own ticket, then creates or joins their team from their ticket's page. The team is in the participants export.`}
                </p>
            </header>

            <div className={classes.counts}>
                <div className={classes.count}><strong>{teams?.length ?? 0}</strong><span>{t`teams`}</span></div>
                <div className={classes.count}><strong>{members}</strong><span>{t`participants in a team`}</span></div>
                <div className={classes.count}><strong>{incomplete}</strong><span>{t`incomplete teams`}</span></div>
            </div>

            <div className={classes.toolbar}>
                <div className={classes.filters}>
                    <Pill active={filter === 'all'} onClick={() => setFilter('all')}>{t`All`}</Pill>
                    <Pill active={filter === 'incomplete'} onClick={() => setFilter('incomplete')}>{t`Incomplete`}</Pill>
                    <Pill active={filter === 'complete'} onClick={() => setFilter('complete')}>{t`Complete`}</Pill>
                </div>
                <TextInput
                    className={classes.search}
                    placeholder={t`Search a team or a participant`}
                    value={search}
                    onChange={(event) => setSearch(event.currentTarget.value)}
                />
            </div>

            {isLoading ? (
                <div className={classes.grid}>
                    {[0, 1, 2].map(index => <Skeleton key={index} height={220} radius={28}/>)}
                </div>
            ) : shown.length === 0 ? (
                <div className={classes.empty}>
                    <IconUsersGroup size={32} stroke={1.5}/>
                    <p>{teams?.length
                        ? t`No team matches.`
                        : t`No team yet. Participants create their team from their ticket's page, after buying.`}</p>
                </div>
            ) : (
                <div className={classes.grid}>
                    {shown.map(team => <TeamCard key={team.id} eventId={eventId!} team={team}/>)}
                </div>
            )}
        </div>
    );
};

export default Teams;
