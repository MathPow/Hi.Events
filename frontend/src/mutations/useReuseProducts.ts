import {useMutation, useQueryClient} from "@tanstack/react-query";
import {IdParam, ReusedProduct} from "../types.ts";
import {productClient} from "../api/product.client.ts";
import {GET_EVENT_PRODUCT_CATEGORIES_QUERY_KEY} from "../queries/useGetProductCategories.ts";
import {GET_PRODUCTS_QUERY_KEY} from "../queries/useGetProducts.ts";

export const useReuseProducts = () => {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: ({eventId, products}: { eventId: IdParam, products: ReusedProduct[] }) =>
            productClient.reuse(eventId, products),

        onSuccess: () => Promise.all([
            queryClient.invalidateQueries({queryKey: [GET_EVENT_PRODUCT_CATEGORIES_QUERY_KEY]}),
            queryClient.invalidateQueries({queryKey: [GET_PRODUCTS_QUERY_KEY]}),
        ]),
    });
};
