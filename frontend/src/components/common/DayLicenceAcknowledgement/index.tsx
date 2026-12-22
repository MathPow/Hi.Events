import {t} from "@lingui/macro";
import {Checkbox, CheckboxProps} from "@mantine/core";

// The text Athlétisme Québec requires each participant to accept (§6.3 of its licence rules).
export const DayLicenceAcknowledgement = (props: CheckboxProps) => (
    <Checkbox
        required
        label={t`I acknowledge that a $5 day licence (+QST/GST/fees) or a regular Athlétisme Québec/Athletics Canada membership is required to take part in this event. The day licence is a one-day right of access to an event sanctioned by Athlétisme Québec and contributes to the development of running in Québec and in Canada. It includes civil liability insurance and accident insurance, and is free for children 12 and under. For any question, contact Athlétisme Québec at info@athletisme.qc.ca`}
        {...props}
    />
);
