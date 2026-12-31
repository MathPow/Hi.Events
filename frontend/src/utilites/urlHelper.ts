import {Event, IdParam, ImageType, Organizer, Image} from "../types.ts";
import {getConfig} from "./config.ts";

export const eventCheckoutPath = (eventId: IdParam, orderShortId: IdParam, subPage = '') => {
    return `/checkout/${eventId}/${orderShortId}/${subPage}`;
}

export const eventPreviewPath = (eventId: IdParam) => {
    return `/event/${eventId}/preview`;
}

export const eventHomepagePath = (event: Event) => {
    return `/event/${event?.id}/${event?.slug}`;
}

// L'etat d'un lien vers un evenement ouvert depuis Mes billets: le retour de la page de
// l'evenement y ramene (a la meme adresse, jeton compris) au lieu de l'organisateur.
export interface EventPageBackState {
    myTicketsPath: string;
}

export const backToMyTickets = (myTicketsPath: string): EventPageBackState => ({myTicketsPath});

export const organizerHomepagePath = (organizer: Organizer) => {
    return `/events/${organizer?.id}/${organizer?.slug}`;
}

export const organizerHomepageUrl = (organizer: Organizer) => {
    return getConfig('VITE_FRONTEND_URL') + organizerHomepagePath(organizer);
}

export const eventCheckoutUrl = (eventId: IdParam, orderShortId: IdParam, subPage = '') => {
    return getConfig('VITE_FRONTEND_URL') + eventCheckoutPath(eventId, orderShortId, subPage);
}

export const eventHomepageUrl = (event: Event) => {
    return getConfig('VITE_FRONTEND_URL') + eventHomepagePath(event);
}

export const affiliatePartnerPageUrl = (publicToken: string) => {
    return getConfig('VITE_FRONTEND_URL') + `/partner/${publicToken}`;
}

export const affiliateShareUrl = (event: Event, affiliateCode: string, promoCode?: string | null) => {
    const params = new URLSearchParams({aff: affiliateCode});
    if (promoCode) {
        params.set('promo_code', promoCode);
    }
    return eventHomepageUrl(event) + '?' + params.toString();
}

export const eventCoverImageUrl = (event: Event) => {
    return event?.images?.find((image) => image.type === 'EVENT_COVER')?.url;
}

// The cover sent as a video, when it was; the cover image is then its first frame.
export const eventCoverVideoUrl = (event: Event): string | undefined => {
    return event?.images?.find((image) => image.type === 'EVENT_COVER_VIDEO')?.url;
}

export const eventCoverImage = (event: Event): Image | undefined => {
    return event?.images?.find((image) => image.type === 'EVENT_COVER');
}

// The event's photos after its cover, in the order they were added.
export const eventGalleryImages = (event: Event): Image[] => {
    return (event?.images ?? [])
        .filter((image) => image.type === 'EVENT_GALLERY')
        // In the order chosen by dragging; the photos added since then follow, oldest first.
        .sort((a, b) => (a.position ?? Number.MAX_SAFE_INTEGER) - (b.position ?? Number.MAX_SAFE_INTEGER)
            || Number(a.id) - Number(b.id));
}

export const imageUrl = (imageType: ImageType, images?: Image[], fallbackUrl?: string) => {
    if (!images || images.length === 0) {
        return fallbackUrl || getConfig('VITE_DEFAULT_IMAGE_URL');
    }

    const image = images.find((img) => img.type === imageType);
    if (image) {
        return image.url;
    }
    return fallbackUrl || getConfig('VITE_DEFAULT_IMAGE_URL');
}

export const organizerPreviewPath = (organizerId: IdParam) => {
    return `/organizer/${organizerId}/preview`;
}
