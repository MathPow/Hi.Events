import {t} from "@lingui/macro";
import {TextInput} from "@mantine/core";
import {UseFormReturnType} from "@mantine/form";
import {Product} from "../../../../types.ts";
import {PillChoice} from "../../../common/Pill";
import {checkoutClasses} from "../../../layouts/Checkout/CheckoutColumns";
import classes from "./CollectInformation.module.scss";

export type CheckoutTeamMode = 'create' | 'join' | 'same' | 'later';

export interface CheckoutTeamValue {
    mode: CheckoutTeamMode;
    name: string;
    invite_code: string;
    // The index, in the order's products, of the ticket whose team this one joins.
    same_as: number | null;
}

export const emptyTeamValue = (mode: CheckoutTeamMode = 'later'): CheckoutTeamValue =>
    ({mode, name: '', invite_code: '', same_as: null});

/** What the order sends: nothing for « Plus tard ». */
export const teamPayload = (team?: CheckoutTeamValue) => {
    if (!team || team.mode === 'later') {
        return null;
    }
    if (team.mode === 'create') {
        return {mode: 'create', name: team.name.trim()};
    }
    if (team.mode === 'join') {
        return {mode: 'join', invite_code: team.invite_code.trim()};
    }
    return {mode: 'same', same_as: team.same_as};
};

export interface EarlierTeam {
    index: number;
    label: string;
}

/**
 * « Équipe » in a ticket's card at checkout, for a ticket offered in teams or relay: the participant
 * creates their team, joins one with the captain's code, joins the team of an earlier ticket of the
 * same order, or chooses later from their ticket.
 */
export const CheckoutTeamChoice = ({form, index, product, earlier}: {
    form: UseFormReturnType<any>,
    index: number,
    product: Product,
    // The earlier tickets of the order, same ticket, that create or join a team.
    earlier: EarlierTeam[],
}) => {
    const path = `products.${index}.team`;
    const team: CheckoutTeamValue = form.values.products[index]?.team ?? emptyTeamValue();
    const isRelay = product.team_type === 'RELAY';
    const error = form.errors[path];

    const sameOptions = earlier.map(candidate => {
        const name = candidate.label;
        return {value: `same-${candidate.index}`, label: t`With ${name}`};
    });
    const value = team.mode === 'same' ? `same-${team.same_as}` : team.mode;

    const choose = (choice: string) => {
        form.clearFieldError(path);
        if (choice.startsWith('same-')) {
            form.setFieldValue(path, {...team, mode: 'same', same_as: Number(choice.slice(5))});
            return;
        }
        form.setFieldValue(path, {...team, mode: choice as CheckoutTeamMode, same_as: null});
    };

    return (
        <div className={classes.teamChoice}>
            <p className={checkoutClasses.subCardTitle}>{isRelay ? t`Relay team` : t`Team`}</p>
            <PillChoice
                label={isRelay ? t`Relay team` : t`Team`}
                value={value}
                options={[
                    {value: 'create', label: t`Create a team`},
                    {value: 'join', label: t`Join with a code`},
                    ...sameOptions,
                    {value: 'later', label: t`Later`},
                ]}
                onChange={choose}
            />
            {team.mode === 'create' && (
                <TextInput
                    withAsterisk
                    label={t`Team name`}
                    description={t`This participant becomes its captain. Their ticket will have the link to send to the others.`}
                    maxLength={80}
                    {...form.getInputProps(`${path}.name`)}
                    error={error}
                />
            )}
            {team.mode === 'join' && (
                <TextInput
                    withAsterisk
                    label={t`Team code`}
                    description={t`Paste the link or the code the captain sent you.`}
                    placeholder="ABCD2345"
                    {...form.getInputProps(`${path}.invite_code`)}
                    onChange={(event) => form.setFieldValue(`${path}.invite_code`, event.currentTarget.value.split('/').pop() ?? '')}
                    error={error}
                />
            )}
            {(team.mode === 'same' || team.mode === 'later') && (
                <p className={classes.teamChoiceNote}>
                    {team.mode === 'same'
                        ? t`Both tickets will be in the same team.`
                        : t`You can create or join the team later, from the ticket.`}
                </p>
            )}
            {(team.mode === 'same' || team.mode === 'later') && error && <p className={classes.teamChoiceError}>{error}</p>}
        </div>
    );
};
