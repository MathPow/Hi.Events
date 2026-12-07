import {eventsClient} from "../../../api/event.client.ts";
import {eventsSettingsClient} from "../../../api/event-settings.client.ts";
import {productCategoryClient} from "../../../api/product-category.client.ts";
import {productClient} from "../../../api/product.client.ts";
import {SuggestedEvent, SuggestedPlace, SuggestedProduct} from "../../../api/organizer.client.ts";
import {IdParam, Organizer, Product, ProductPriceType, ProductType, TaxAndFee, VenueAddress} from "../../../types.ts";

// A venue name alone is enough; a street address also needs its city and postal code.
export const venueAddress = (place: SuggestedPlace | null): VenueAddress | null => {
    if (!place) {
        return null;
    }
    const full = Boolean(place.address && place.city && place.postal);
    if (!place.venue && !full) {
        return null;
    }

    return {
        venue_name: place.venue ?? undefined,
        address_line_1: full ? place.address ?? undefined : undefined,
        city: place.city ?? undefined,
        state_or_region: 'QC',
        zip_or_postal_code: full ? place.postal ?? undefined : undefined,
        country: 'CA',
    } as VenueAddress;
};

const product = (item: SuggestedProduct, productType: ProductType, categoryId: IdParam, taxIds: IdParam[]): Product => ({
    title: item.title,
    description: item.description ?? undefined,
    type: item.price && item.price > 0 ? ProductPriceType.Paid : ProductPriceType.Free,
    product_type: productType,
    prices: [{price: item.price ?? 0}],
    product_category_id: categoryId,
    tax_and_fee_ids: taxIds,
});

/**
 * The organizer's next event, as the welcome step found it: a draft with its place, its cover and
 * the tickets whose price was found, like a showcase. Nothing goes on sale: the organizer checks it.
 */
export const createDraftEvent = async ({event, organizer, organizerPlace, cover, taxes}: {
    event: SuggestedEvent,
    organizer: Organizer,
    organizerPlace: SuggestedPlace | null,
    cover: File | null,
    taxes: TaxAndFee[],
}): Promise<IdParam> => {
    const created = await eventsClient.create({
        title: event.title.slice(0, 150),
        description: event.description ?? undefined,
        category: event.category,
        // The event's wall clock: the server reads it in the event's timezone.
        start_date: event.start.replace(' ', 'T'),
        end_date: event.end?.replace(' ', 'T'),
        organizer_id: organizer.id,
        currency: organizer.currency ?? 'CAD',
        timezone: organizer.timezone ?? 'America/Toronto',
    });
    const eventId = created.data.id as IdParam;

    const place = venueAddress(event.location) ?? venueAddress(organizerPlace);
    if (place) {
        await eventsSettingsClient.partialUpdate(eventId, {location_details: place});
    }

    const categoryId = (await productCategoryClient.all(eventId)).data[0]?.id as IdParam;
    const taxIds = taxes.filter(tax => tax.is_default && tax.is_active && tax.id).map(tax => tax.id as IdParam);
    const priced = (items: SuggestedProduct[]) => items.filter(item => item.price !== null);
    for (const ticket of priced(event.tickets)) {
        await productClient.create(eventId, product(ticket, ProductType.Ticket, categoryId, taxIds));
    }
    for (const option of priced(event.options)) {
        await productClient.create(eventId, product(option, ProductType.General, categoryId, taxIds));
    }

    if (cover) {
        await eventsClient.uploadEventImage(eventId, cover);
    }

    return eventId;
};
