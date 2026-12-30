import {RefObject} from "react";
import {useIsomorphicEffect} from "@mantine/hooks";

// Marks the container with data-cramped when its table is wider than the room it has (half a laptop
// screen, the sidebar open…), whatever the window's width: the styles then show the rows like on phones
// instead of hiding the last columns behind a sideways scroll.
export const useCrampedTable = (containerRef: RefObject<HTMLElement | null>) => {
    useIsomorphicEffect(() => {
        const container = containerRef.current;
        if (!container || typeof ResizeObserver === 'undefined') {
            return;
        }

        const measure = () => {
            container.removeAttribute('data-cramped');
            const table = container.querySelector('table');
            const viewport = table?.closest('.mantine-ScrollArea-viewport');
            if (table && viewport && table.scrollWidth > viewport.clientWidth + 1) {
                container.setAttribute('data-cramped', '');
            }
        };

        measure();
        const resizeObserver = new ResizeObserver(measure);
        resizeObserver.observe(container);
        const contentObserver = new MutationObserver(measure);
        contentObserver.observe(container, {childList: true, subtree: true, characterData: true});

        return () => {
            resizeObserver.disconnect();
            contentObserver.disconnect();
        };
    }, [containerRef]);
};
