import {ReactNode} from "react";

// En dessous de ce nombre, les places restantes s'annoncent en pastille, un petit billet devant.
export const FEW_SPOTS_LEFT = 10;

// Des formes pleines, de la couleur du texte: pareilles sur tous les appareils.
export const FlameIcon = () => (
    <svg aria-hidden width="1.15em" height="1.15em" viewBox="0 0 16 16" style={{flexShrink: 0}}>
        <path
            fill="currentColor" fillRule="evenodd"
            d="M8.7 0.8C9.1 3.6 13.2 5.6 13.2 10C13.2 13.1 10.9 15.2 8 15.2C5.1 15.2 2.8 13.1 2.8 10.1C2.8 8.1 3.8 6.6 4.9 5.6C5.1 6.8 5.6 7.5 6.3 7.8C6 5.1 6.9 2.4 8.7 0.8ZM8.2 9C7.7 10.4 6.2 11 6.2 12.2C6.2 13.2 7 13.8 8 13.8C9 13.8 9.8 13.2 9.8 12.2C9.8 11 8.6 10.4 8.2 9Z"/>
    </svg>
);

export const FewTicketsIcon = () => (
    <svg aria-hidden width="1.25em" height="1.25em" viewBox="0 0 16 16" style={{flexShrink: 0}}>
        <path
            fill="currentColor" fillRule="evenodd"
            d="M2 3.5H14C14.6 3.5 15 3.9 15 4.5V6.3C14.1 6.4 13.4 7.1 13.4 8C13.4 8.9 14.1 9.6 15 9.7V11.5C15 12.1 14.6 12.5 14 12.5H2C1.4 12.5 1 12.1 1 11.5V9.7C1.9 9.6 2.6 8.9 2.6 8C2.6 7.1 1.9 6.4 1 6.3V4.5C1 3.9 1.4 3.5 2 3.5ZM9.4 5.2V6.8H10.5V5.2ZM9.4 9.2V10.8H10.5V9.2Z"/>
    </svg>
);

// La police pose ses lettres trop haut dans leur ligne: le texte redescend au milieu de la pastille.
export const BadgeLabel = ({children}: { children: ReactNode }) => (
    <span style={{position: 'relative', top: '0.11em'}}>{children}</span>
);
