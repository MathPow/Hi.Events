import {useEffect} from "react";
import {plural, t} from "@lingui/macro";
import {Link, useParams} from "react-router";
import {Button} from "@mantine/core";
import {IconUsersGroup} from "@tabler/icons-react";
import {useGetTeamInvitePublic} from "../../../queries/useGetTeamInvitePublic.ts";
import {useGetEventPublic} from "../../../queries/useGetEventPublic.ts";
import {rememberTeamInvite} from "../../../api/team.client.ts";
import {eventHomepagePath} from "../../../utilites/urlHelper.ts";
import {HomepageInfoMessage} from "../../common/HomepageInfoMessage";
import {PublicBarLink, PublicPageBar} from "../../common/PublicPageBar";
import print from "../product-widget/PrintOrder/PrintOrder.module.scss";
import ticket from "../product-widget/AttendeeProductAndInformation/AttendeeProductAndInformation.module.scss";
import classes from "./TeamInvite.module.scss";

/**
 * The captain's invite link: which team, for which ticket, how many spots are left. The code is
 * kept in the browser, so the ticket bought next offers to join this team in one click.
 */
const TeamInvite = () => {
    const {eventId, inviteCode} = useParams();
    const {data: invite, isError, isLoading} = useGetTeamInvitePublic(eventId, inviteCode);
    const {data: event} = useGetEventPublic(eventId);

    useEffect(() => {
        if (invite && eventId && inviteCode) {
            rememberTeamInvite(eventId, inviteCode);
        }
    }, [invite, eventId, inviteCode]);

    if (isError) {
        return (
            <HomepageInfoMessage
                status="not_found"
                message={t`Team not found`}
                subtitle={t`This invite link no longer works. Ask the captain for a new one.`}
            />
        );
    }

    if (isLoading || !invite) {
        return null;
    }

    const isRelay = invite.team_type === 'RELAY';
    const full = invite.spots_left === 0;
    const spots = invite.spots_left;
    const remaining = spots ?? 0;
    const ticketTitle = invite.product_title ?? '';

    return (
        <main className={print.page}>
            <style>
                {/* eslint-disable-next-line lingui/no-unlocalized-strings */}
                {`body, .ssr-loader { background-color: var(--dehors-creme) !important; }`}
            </style>
            {/* eslint-disable-next-line lingui/no-unlocalized-strings */}
            <PublicPageBar left={<PublicBarLink to={'/'}>Billetterie Dehors</PublicBarLink>}/>

            <header className={print.hero} data-rough>
                <p className={print.kicker}>{isRelay ? t`You're invited to the relay` : t`You're invited to the team`}</p>
                <h1 className={print.heroTitle}>{invite.name}</h1>
                <p className={print.heroLine}>{invite.event_title}</p>
            </header>

            <section className={ticket.routeCard} data-rough>
                <p className={classes.line}>
                    <IconUsersGroup size={20} stroke={1.75} aria-hidden/>
                    <span>{t`Ticket: ${ticketTitle}`}</span>
                </p>
                <ul className={ticket.teamMembers}>
                    {invite.members.map(member => (
                        <li key={member.id}>
                            {isRelay && <span className={ticket.teamLeg}>{member.team_leg ?? '–'}</span>}
                            <span className={ticket.teamMemberName}>
                                {member.name}
                                {member.is_captain && <em> · {t`captain`}</em>}
                            </span>
                        </li>
                    ))}
                </ul>
                <p className={ticket.teamSpots}>
                    {full ? t`The team is complete.` : spots === null ? t`No limit of members.` : plural(remaining, {one: '# spot left', other: '# spots left'})}
                </p>

                {!full && (
                    <>
                        <ol className={classes.steps}>
                            <li>{t`Buy your own ticket « ${ticketTitle} ».`}</li>
                            <li>{t`On your ticket's page, under « My team », click Join: the code is already filled in.`}</li>
                        </ol>
                        {event && (
                            <Button component={Link} to={eventHomepagePath(event)} size="md">
                                {t`Get my ticket`}
                            </Button>
                        )}
                        <p className={ticket.liveHelp}>
                            {t`Already have your ticket? Open it from your confirmation email and join with the code ${inviteCode}.`}
                        </p>
                    </>
                )}
            </section>
        </main>
    );
};

export default TeamInvite;
