import type {Approval} from "./assistant.ts";

/**
 * What the assistant changes right away when the person asks for it: how a page looks and what it
 * offers, all of it easy to put back. Everything else waits for a click: money, emails to
 * attendees, going live, orders and attendees, deletions, and any route not listed here.
 */
const DIRECT_ROUTES: Array<[methods: Array<Approval["method"]>, path: RegExp]> = [
    [["PUT"], /^\/events\/\d+$/],
    [["POST"], /^\/events\/\d+\/(products|product-categories|questions|promo-codes|capacity-assignments|check-in-lists)$/],
    [["PUT"], /^\/events\/\d+\/(products|product-categories|questions|promo-codes|capacity-assignments|check-in-lists)\/\d+$/],
    [["POST"], /^\/events\/\d+\/(products|questions)\/sort$/],
    [["POST"], /^\/events\/\d+\/reusable-products$/],
    [["POST"], /^\/events\/\d+\/questions\/participant-form$/],
    [["POST"], /^\/organizers\/\d+\/documents(\/\d+\/duplicate)?$/],
    [["PATCH"], /^\/organizers\/\d+\/documents\/\d+$/],
];

const SETTINGS_ROUTE = /^\/(events|organizers)\/\d+\/settings$/;

// The settings also hold payments, invoices, the page's password and tracking: only the looks and texts.
const DIRECT_SETTINGS = [
    /^homepage_(theme_settings|background_type|.*_color)$/,
    /^ticket_design_settings$/,
    /^seo_(title|description|keywords)$/,
    /^(pre|post)_checkout_message$/,
    /^continue_button_text$/,
    /^product_info_(message|icon)$/,
    /^location_details$/,
    /^faqs$/,
    /^[a-z]+_handle$/,
    /^social_media_layout$/,
];

export function needsApproval({method, path, body}: Pick<Approval, "method" | "path" | "body">): boolean {
    const isObject = typeof body === "object" && body !== null && !Array.isArray(body);

    // A new event stays a draft until the person puts it online.
    if (method === "POST" && path === "/events") {
        const status = isObject ? (body as { status?: unknown }).status : undefined;
        return status !== undefined && status !== "DRAFT";
    }
    if (method === "PATCH" && SETTINGS_ROUTE.test(path)) {
        const fields = isObject ? Object.keys(body as object) : [];
        return !fields.length || !fields.every((field) => DIRECT_SETTINGS.some((allowed) => allowed.test(field)));
    }
    return !DIRECT_ROUTES.some(([methods, route]) => methods.includes(method) && route.test(path));
}
