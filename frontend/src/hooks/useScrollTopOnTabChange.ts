import {RefObject, useEffect, useRef} from "react";

const scrollParent = (element: HTMLElement | null): HTMLElement | null => {
    for (let node = element?.parentElement; node; node = node.parentElement) {
        const {overflowY} = window.getComputedStyle(node);
        if ((overflowY === 'auto' || overflowY === 'scroll') && node.scrollHeight > node.clientHeight) {
            return node;
        }
    }
    return null;
};

// Un nouvel onglet s'ouvre en haut de sa page (pas la ou l'onglet precedent etait rendu),
// sauf quand le lien vise une section (#ancre), que la page fait defiler elle-meme.
export const useScrollTopOnTabChange = (anchorRef: RefObject<HTMLElement | null>, active: string, hasAnchor = false) => {
    const previous = useRef(active);

    useEffect(() => {
        if (previous.current === active) {
            return;
        }
        previous.current = active;

        if (hasAnchor) {
            return;
        }

        const container = scrollParent(anchorRef.current);
        if (container) {
            container.scrollTo({top: 0});
        } else {
            window.scrollTo({top: 0});
        }
    }, [active, hasAnchor, anchorRef]);
};
