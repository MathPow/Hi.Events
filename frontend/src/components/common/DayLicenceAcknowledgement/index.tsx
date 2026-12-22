import {t} from "@lingui/macro";
import {Checkbox, CheckboxProps} from "@mantine/core";

// Word for word the text of Athlétisme Québec's integration guide (section 5), in both languages.
export const DayLicenceAcknowledgement = (props: CheckboxProps) => (
    <Checkbox
        required
        label={t`I acknowledge that a $5 day license (+QST/GST) or a regular membership with Athletics Quebec/Athletics Canada is required to participate in this event. The day license grants access for one day to an event sanctioned by Athletics Quebec and contributes to the development of running in Quebec and Canada. It includes liability and accident insurance and is free for youth aged 12 and under. By obtaining this, I consent to the information necessary for its issuance and for the fulfillment of AQ's mission (name, surname, gender, date of birth, email, province, event, results, city and postal code) being transmitted to AQ. For any questions, contact Athletics Quebec at info@athletisme.qc.ca`}
        {...props}
    />
);
