import {useCallback, useEffect, useLayoutEffect, useRef, useState} from "react";

/**
 * The dock's outline, the same as Colonify's: the field is a pill, and the conversation unfolds above
 * it, a little narrower, flowing into it through hollow corners. One shape, one path.
 *
 * Opening and closing animate a single number, the visible height of the conversation: each frame
 * draws the outline and the conversation's reveal from it, so they never drift apart. The styles are
 * written straight to the elements: no React render per frame.
 */

// Tall enough for any field and conversation; its bottom sits on the field's.
export const SHAPE_HEIGHT = 1600;
const FIELD_RADIUS = 26;
const TRAY_RADIUS = 24;
const FILLET = 16;
const INSET = FIELD_RADIUS + FILLET;
const DURATION = 320;
// Under this width, the conversation is as wide as the field: no room to lose.
const NARROW = 560;

const ease = (t: number) => 1 - (1 - t) ** 4;
const round = (value: number) => Math.round(value * 100) / 100;

/** `width` and `field` are the field's size, `tray` the visible height of the conversation above it. */
export function dockPath(width: number, field: number, tray: number, bottom = SHAPE_HEIGHT): string {
    const narrow = width < NARROW;
    const top = bottom - field;
    const trayTop = top - tray;
    const radius = Math.min(FIELD_RADIUS, field / 2);
    // Same width as the conversation: the field's upper corners straighten as it unfolds.
    const upperRadius = narrow ? Math.max(0, radius - tray) : radius;
    const inset = narrow ? 0 : INSET;
    const trayRadius = Math.min(TRAY_RADIUS, tray / 2);
    const fillet = narrow ? 0 : Math.min(FILLET, tray - trayRadius);
    const arc = (r: number, sweep: 0 | 1, x: number, y: number) => `A ${round(r)} ${round(r)} 0 0 ${sweep} ${round(x)} ${round(y)}`;
    const line = (x: number, y: number) => `L ${round(x)} ${round(y)}`;

    return [
        `M ${round(inset)} ${round(trayTop + trayRadius)}`,
        arc(trayRadius, 1, inset + trayRadius, trayTop),
        line(width - inset - trayRadius, trayTop),
        arc(trayRadius, 1, width - inset, trayTop + trayRadius),
        line(width - inset, top - fillet),
        arc(fillet, 0, width - inset + fillet, top),
        line(width - upperRadius, top),
        arc(upperRadius, 1, width, top + upperRadius),
        line(width, bottom - radius),
        arc(radius, 1, width - radius, bottom),
        line(radius, bottom),
        arc(radius, 1, 0, bottom - radius),
        line(0, top + upperRadius),
        arc(upperRadius, 1, upperRadius, top),
        line(inset - fillet, top),
        arc(fillet, 0, inset, top - fillet),
        "Z",
    ].join(" ");
}

export const useDockShape = (open: boolean) => {
    const root = useRef<HTMLDivElement>(null);
    const field = useRef<HTMLFormElement>(null);
    const tray = useRef<HTMLDivElement>(null);
    const shape = useRef<SVGSVGElement>(null);
    // What blurs the page behind the outline: only as tall as what shows, a blur is costly.
    const glass = useRef<HTMLDivElement>(null);
    // The conversation stays there until it has finished folding.
    const [mounted, setMounted] = useState(open);
    const state = useRef({open, shown: 0, full: 0, frame: 0, animating: false});

    const draw = useCallback(() => {
        const {shown, full} = state.current;
        if (!root.current || !field.current || !shape.current) {
            return;
        }
        // offsetTop and the like ignore transforms: the layout, not the animation.
        const {offsetLeft, offsetTop, offsetWidth, offsetHeight} = field.current;
        shape.current.style.left = `${offsetLeft}px`;
        shape.current.style.bottom = `${root.current.clientHeight - offsetTop - offsetHeight}px`;
        shape.current.setAttribute("width", String(offsetWidth));
        shape.current.firstElementChild?.setAttribute("d", dockPath(offsetWidth, offsetHeight, shown));

        if (glass.current) {
            const height = offsetHeight + shown;
            const {style} = glass.current;
            style.left = shape.current.style.left;
            style.bottom = shape.current.style.bottom;
            style.width = `${offsetWidth}px`;
            style.height = `${height}px`;
            style.clipPath = `path("${dockPath(offsetWidth, offsetHeight, shown, height)}")`;
        }

        if (tray.current) {
            const progress = full > 0 ? Math.min(1, shown / full) : 0;
            const {style} = tray.current;
            style.marginInline = `${offsetWidth < NARROW ? 0 : INSET}px`;
            style.clipPath = `inset(${round(Math.max(0, full - shown))}px 0 0 0 round ${TRAY_RADIUS}px ${TRAY_RADIUS}px 0 0)`;
            style.transform = progress < 1 ? `translateY(${round((1 - progress) * 14)}px)` : "";
            style.opacity = String(Math.min(1, progress * 1.4));
        }
    }, []);

    const measure = useCallback(() => {
        const current = state.current;
        // The attached files make the field taller: the conversation leaves it the room.
        if (field.current) {
            root.current?.style.setProperty("--field-h", `${field.current.offsetHeight}px`);
        }
        if (field.current && tray.current) {
            current.full = field.current.offsetTop - tray.current.offsetTop;
        }
        if (!current.animating) {
            current.shown = current.open && tray.current ? current.full : 0;
        }
        draw();
    }, [draw]);

    useLayoutEffect(() => {
        if (open) {
            setMounted(true);
        }
    }, [open]);

    useLayoutEffect(() => {
        const current = state.current;
        const {open: wasOpen} = current;
        current.open = open;
        if (open && !mounted) {
            return;
        }
        // Unfolding starts from the height already shown, even in the middle of folding.
        current.animating = current.animating || wasOpen !== open || (open && current.shown === 0);
        measure();
        if (!current.animating) {
            return;
        }

        const from = current.shown;
        const duration = window.matchMedia("(prefers-reduced-motion: reduce)").matches ? 0 : DURATION;
        const start = performance.now();
        const step = (now: number) => {
            const t = duration ? Math.min(1, Math.max(0, (now - start) / duration)) : 1;
            // Read again at each frame: the conversation may grow meanwhile.
            const target = current.open ? current.full : 0;
            current.shown = from + (target - from) * ease(t);
            draw();
            if (t < 1) {
                current.frame = requestAnimationFrame(step);
                return;
            }
            current.animating = false;
            if (!current.open) {
                setMounted(false);
            }
        };
        current.frame = requestAnimationFrame(step);
        return () => cancelAnimationFrame(current.frame);
    }, [open, mounted, measure, draw]);

    useEffect(() => {
        // With its padding: on phones, the dock moves down while typing.
        const observer = new ResizeObserver(measure);
        [root, field, tray].forEach(({current}) => current && observer.observe(current, {box: "border-box"}));
        return () => observer.disconnect();
    }, [mounted, measure]);

    return {root, field, tray, shape, glass, mounted};
};
