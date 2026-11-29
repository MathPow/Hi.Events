import {t} from "@lingui/macro";
import {useGetAccount} from "../../../../../queries/useGetAccount.ts";
import {useIsCurrentUserAdmin} from "../../../../../hooks/useIsCurrentUserAdmin.ts";
import {MembersCard} from "../team/MembersCard.tsx";
import {AccountCard} from "../team/AccountCard.tsx";
import {SettingsCard} from "../SettingsUi.tsx";
import {TeamTabSkeleton} from "./TabSkeletons.tsx";
import classes from "../Settings.module.scss";

// « Équipe »: the people of the account and their roles, and the account itself. The API tokens have their own tab.
export const TeamTab = () => {
    const {data: account} = useGetAccount();
    const isAdmin = useIsCurrentUserAdmin();

    if (!account) {
        return <TeamTabSkeleton/>;
    }

    return (
        <div className={`${classes.grid} ${classes.gridTop}`}>
            {isAdmin ? <MembersCard/> : (
                <SettingsCard full title={t`Team members`}>
                    <p className={classes.bodyText}>{t`Only account administrators can invite people and change their roles.`}</p>
                </SettingsCard>
            )}
            <AccountCard account={account} isAdmin={isAdmin}/>
        </div>
    );
};
