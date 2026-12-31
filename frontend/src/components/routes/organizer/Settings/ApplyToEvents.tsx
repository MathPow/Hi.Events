import {t} from "@lingui/macro";
import {Button} from "@mantine/core";
import {IdParam, OrganizerSettings} from "../../../../types.ts";
import {OrganizerDefaultsGroup} from "../../../../api/organizer.client.ts";
import {useApplyOrganizerDefaults} from "../../../../mutations/useApplyOrganizerDefaults.ts";
import {useUpdateOrganizerSettings} from "../../../../mutations/useUpdateOrganizerSettings.ts";
import {confirmationDialog} from "../../../../utilites/confirmationDialog.tsx";
import {showError, showSuccess} from "../../../../utilites/notifications.tsx";
import classes from "./Settings.module.scss";

/**
 * « Appliquer à mes événements à venir »: the default values of a card are for new events; this gives
 * them to the ones that already exist and are not over.
 */
export const ApplyToEvents = ({organizerId, group, values, question}: {
    organizerId: IdParam,
    group: OrganizerDefaultsGroup,
    values: Partial<OrganizerSettings>,
    question: string,
}) => {
    const updateSettings = useUpdateOrganizerSettings();
    const applyDefaults = useApplyOrganizerDefaults();

    const apply = async () => {
        try {
            // The card saves a moment after each change: what is shown is what gets applied.
            await updateSettings.mutateAsync({organizerId, organizerSettings: values});
            const {data: {updated_count: count}} = await applyDefaults.mutateAsync({organizerId, group});

            showSuccess(count === 0
                ? t`You have no upcoming events`
                : count === 1 ? t`Applied to 1 event` : t`Applied to ${count} events`);
        } catch {
            showError(t`Something went wrong. Please try again.`);
        }
    };

    return (
        <Button variant="outline" className={classes.applyToEvents}
                loading={updateSettings.isPending || applyDefaults.isPending}
                onClick={() => confirmationDialog(question, apply, {confirm: t`Apply`})}>
            {t`Apply to my upcoming events`}
        </Button>
    );
};
