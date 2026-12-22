import {t} from "@lingui/macro";
import {EventSettings, IdParam} from "../../../../../types.ts";
import {useGetAccount} from "../../../../../queries/useGetAccount.ts";
import {useSetEventDayLicence} from "../../../../../mutations/useSetEventDayLicence.ts";
import {showError} from "../../../../../utilites/notifications.tsx";
import {SettingsCard, ToggleRow} from "../../../organizer/Settings/SettingsUi.tsx";
import {DayLicenceSummaryTable} from "./DayLicenceSummaryTable.tsx";
import extra from "../EventSettings.module.scss";

// « Licence journalière »: for an event sanctioned by Athlétisme Québec. Only shown to the accounts
// the platform has allowed.
export const DayLicenceCard = ({eventId, settings}: { eventId: IdParam, settings: EventSettings }) => {
    const {data: account} = useGetAccount();
    const setDayLicence = useSetEventDayLicence();

    if (!account?.day_licence_allowed && !settings.day_licence_enabled) {
        return null;
    }

    const enabled = setDayLicence.isPending ? !!setDayLicence.variables?.enabled : !!settings.day_licence_enabled;

    const toggle = (checked: boolean) => setDayLicence.mutate({eventId, enabled: checked}, {
        onError: (error: any) => showError(
            error?.response?.data?.errors?.enabled?.[0]
            ?? error?.response?.data?.message
            ?? t`The day licence could not be saved. Please try again.`
        ),
    });

    return (
        <SettingsCard
            id="day-licence-settings"
            className={extra.anchored}
            title={t`Day licence`}
            subtitle={t`For an event sanctioned by Athlétisme Québec.`}
        >
            <ToggleRow
                label={t`Add the Athlétisme Québec day licence`}
                hint={t`Each participant pays a $5 licence (plus taxes) at checkout, shown on its own line. It is free for children 12 and under and for free registrations. The money goes to Athlétisme Québec, not to you. Each participant fills in their own form, with what the federation asks for: date of birth, gender, city, province and postal code. Tickets can no longer be transferred.`}
                checked={enabled}
                disabled={setDayLicence.isPending}
                onChange={toggle}
            />
            {settings.day_licence_enabled && <DayLicenceSummaryTable eventId={eventId}/>}
        </SettingsCard>
    );
};
