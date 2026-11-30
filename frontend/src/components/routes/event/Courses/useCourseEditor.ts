import {useCallback, useEffect, useRef, useState} from "react";
import {LatLng, nearestAlong} from "../../../../utilites/course/geo.ts";
import {CourseKind} from "../../../../utilites/course/gpx.ts";
import {CourseSurface} from "../../../../utilites/course/routing.ts";
import {CourseDraft, routeDraft, viaPoints, withoutSpurs} from "../../../../utilites/course/proposals.ts";

const MAX_HISTORY = 30;
// A point that the route can only reach up a short dead end was dropped a little off it: it moves back
// to where the dead end leaves the course, instead of the course running there and back. Longer, the
// dead end is taken as meant (a lookout).
const MAX_ACCIDENTAL_SPUR_M = 250;

/**
 * The course being edited: its points, the line routed through them, and every change undoable.
 * Each change routes again; an answer that comes back after a newer change is dropped.
 */
export const useCourseEditor = (kind: CourseKind, surface: CourseSurface) => {
    const [draft, setDraft] = useState<CourseDraft | null>(null);
    const history = useRef<CourseDraft[]>([]);
    const [undoCount, setUndoCount] = useState(0);
    const [routing, setRouting] = useState(false);
    const [failed, setFailed] = useState(false);
    const sequence = useRef(0);
    const latest = useRef<CourseDraft | null>(null);
    latest.current = draft;

    useEffect(() => () => {
        sequence.current++;
    }, []);

    const remember = useCallback((previous: CourseDraft) => {
        history.current = [...history.current.slice(-MAX_HISTORY + 1), previous];
        setUndoCount(history.current.length);
    }, []);

    /** A course from elsewhere (a proposal, a saved file): nothing to undo yet. */
    const load = useCallback((next: CourseDraft | null) => {
        sequence.current++;
        setRouting(false);
        setFailed(false);
        history.current = [];
        setUndoCount(0);
        setDraft(next);
    }, []);

    const reroute = useCallback(async (waypoints: LatLng[]) => {
        const current = latest.current;
        const run = ++sequence.current;
        setRouting(true);
        setFailed(false);
        const isFixed = (index: number) => index === 0 || (kind === 'line' && index === waypoints.length - 1);
        const next = await routeDraft(kind, waypoints, surface)
            .then((routed) => routed && withoutSpurs(routed, kind, surface, isFixed, undefined, MAX_ACCIDENTAL_SPUR_M))
            .catch(() => null);
        if (run !== sequence.current) {
            return;
        }
        setRouting(false);
        if (!next) {
            setFailed(true);
            return;
        }
        if (current) {
            remember(current);
        }
        setDraft(next);
    }, [kind, surface, remember]);

    const move = useCallback((index: number, position: LatLng) => {
        const current = latest.current;
        if (!current) {
            return;
        }
        const waypoints = current.waypoints.map((p, i) => (i === index ? position : p));
        void reroute(waypoints);
    }, [reroute]);

    const remove = useCallback((index: number) => {
        const current = latest.current;
        if (!current || index === 0 || current.waypoints.length <= 2) {
            return;
        }
        void reroute(current.waypoints.filter((_, i) => i !== index));
    }, [reroute]);

    /** Where a point on the line goes among the others: before the first one further along. */
    const insertionIndex = useCallback((current: CourseDraft, position: LatLng) => {
        const line = current.line.points;
        const via = viaPoints(kind, current.waypoints);
        let fromIndex = 0;
        const alongs = via.map((p) => {
            const hit = nearestAlong(p, line, fromIndex);
            fromIndex = hit.index;
            return hit.along;
        });
        const clicked = nearestAlong(position, line);
        let insertAt = alongs.findIndex((along, i) => i > 0 && along > clicked.along);
        if (insertAt === -1) {
            insertAt = via.length - 1;
        }
        // A loop's last stop is its start again: insert among the real points.
        insertAt = Math.min(insertAt, current.waypoints.length - (kind === 'line' ? 1 : 0));

        return {at: Math.max(1, insertAt), point: clicked.point};
    }, [kind]);

    /** A point added where the line was clicked, in the right place among the others; the line stays as it is. */
    const insertOnLine = useCallback((position: LatLng) => {
        const current = latest.current;
        if (!current) {
            return;
        }
        const {at, point} = insertionIndex(current, position);
        const waypoints = [...current.waypoints.slice(0, at), point, ...current.waypoints.slice(at)];
        remember(current);
        setDraft({waypoints, line: current.line});
    }, [insertionIndex, remember]);

    /** The line grabbed anywhere and dropped elsewhere, like on Google Maps: a new point there, routed through. */
    const dragFromLine = useCallback((grabbed: LatLng, dropped: LatLng) => {
        const current = latest.current;
        if (!current) {
            return;
        }
        const {at} = insertionIndex(current, grabbed);
        void reroute([...current.waypoints.slice(0, at), dropped, ...current.waypoints.slice(at)]);
    }, [insertionIndex, reroute]);

    /** Drawing by hand: each click is the next point (the course still comes back to its start for a loop). */
    const append = useCallback((position: LatLng, start: LatLng) => {
        const current = latest.current;
        const waypoints = current ? [...current.waypoints, position] : [start, position];
        void reroute(waypoints);
    }, [reroute]);

    const undo = useCallback(() => {
        const last = history.current[history.current.length - 1];
        if (!last) {
            return;
        }
        sequence.current++;
        history.current = history.current.slice(0, -1);
        setUndoCount(history.current.length);
        setRouting(false);
        setFailed(false);
        setDraft(last);
    }, []);

    /** The same points routed again, for another surface. */
    const rerouteAll = useCallback(() => {
        const current = latest.current;
        if (current) {
            void reroute(current.waypoints);
        }
    }, [reroute]);

    return {draft, routing, failed, canUndo: undoCount > 0, load, move, remove, insertOnLine, insertionIndex, dragFromLine, append, undo, rerouteAll};
};
