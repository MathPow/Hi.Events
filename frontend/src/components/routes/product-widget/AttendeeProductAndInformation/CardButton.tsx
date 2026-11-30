import {ReactNode} from "react";
import {Loader} from "@mantine/core";
import shell from "../../../layouts/OrganizerHomepage/OrganizerHomepage.module.scss";
import classes from './AttendeeProductAndInformation.module.scss';

/**
 * The site's button (OrganizerHomepage .button, as « Transférer mon billet »): brown and filled for the
 * card's action, a plain underlined link for the way out (Annuler, Quitter).
 */
export const CardButton = ({children, onClick, type = 'button', loading, variant = 'filled'}: {
    children: ReactNode,
    onClick?: () => void,
    type?: 'button' | 'submit',
    loading?: boolean,
    variant?: 'filled' | 'link',
}) => {
    if (variant === 'link') {
        return (
            <button type={type} className={classes.cardLink} onClick={onClick} disabled={loading}>
                {children}
            </button>
        );
    }

    return (
        <button type={type} className={`${shell.button} ${shell.buttonFilled}`} data-rough="button"
                onClick={onClick} disabled={loading} aria-busy={loading || undefined}>
            {loading && <Loader size={18} color="currentColor"/>}
            {children}
        </button>
    );
};
