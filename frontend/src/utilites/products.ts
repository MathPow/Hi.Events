import {Attendee, Product, ProductPriceType} from "../types.ts";

export const hasMultiplePrices = (product?: Pick<Product, 'type'>): boolean => {
    return product?.type === ProductPriceType.Tiered || product?.type === ProductPriceType.Sized;
}

// Le produit peut manquer: supprime apres l'annulation de la commande du participant.
export const getAttendeeProductTitle = (attendee: Attendee, product?: Product | null): string => {
    if (!product) {
        return '';
    }

    if (!hasMultiplePrices(product)) {
        return product.title;
    }

    const productPrice = product.prices
        ?.find(price => price.id === attendee.product_price_id);

    return product.title + (productPrice?.label ? ` - ${productPrice.label}` : '');
}

export const getAttendeeProductPrice = (attendee: Attendee, product?: Product | null): number => {
    const productPrice = product?.prices
        ?.find(price => price.id === attendee.product_price_id);

    return productPrice?.price ?? 0;
}
