import {useMutation, useQueryClient} from "@tanstack/react-query";
import {IdParam} from "../types.ts";
import {productClient} from "../api/product.client.ts";
import {GET_REUSABLE_PRODUCTS_QUERY_KEY} from "../queries/useGetReusableProducts.ts";

export const useHideReusableProduct = () => {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: ({eventId, productId}: { eventId: IdParam, productId: IdParam }) =>
            productClient.hideReusable(eventId, productId),

        onSuccess: () => queryClient.invalidateQueries({queryKey: [GET_REUSABLE_PRODUCTS_QUERY_KEY]}),
    });
};
