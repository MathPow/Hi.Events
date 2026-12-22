import {t} from "@lingui/macro";
import {Alert, TextInput} from "@mantine/core";
import {UseFormReturnType} from "@mantine/form";
import {formatCurrency} from "../../../utilites/currency.ts";

interface DayLicenceParticipantFieldsProps {
    form: UseFormReturnType<any>;
    // What to collect with the ticket, taxes included; nothing for a free registration.
    licencePrice: number;
}

/**
 * What Athlétisme Québec requires for a participant registered outside the checkout (by hand or
 * at the door): the insurance covers them by name, and members pay the licence too.
 */
export const DayLicenceParticipantFields = ({form, licencePrice}: DayLicenceParticipantFieldsProps) => {
    const price = formatCurrency(licencePrice, 'CAD');

    return (
        <>
            <TextInput
                required
                type="date"
                label={t`Date of birth`}
                {...form.getInputProps('date_of_birth')}
            />
            <TextInput
                required
                label={t`City`}
                {...form.getInputProps('city')}
            />
            <TextInput
                required
                label={t`Postal code`}
                {...form.getInputProps('postal_code')}
            />
            {licencePrice > 0 && (
                <Alert color="orange" variant="light" mb="md">
                    {t`Also collect ${price} for the Athlétisme Québec day licence, members included. It is free for children 12 and under. The organizer hands this amount over to Dehors, and shows the participant the licence notice before they pay.`}
                </Alert>
            )}
        </>
    );
};
