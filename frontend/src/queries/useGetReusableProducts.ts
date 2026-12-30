import {useQuery} from "@tanstack/react-query";
import {IdParam} from "../types.ts";
import {productClient} from "../api/product.client.ts";

export const GET_REUSABLE_PRODUCTS_QUERY_KEY = 'getReusableProducts';

export const useGetReusableProducts = (eventId: IdParam) => useQuery({
    queryKey: [GET_REUSABLE_PRODUCTS_QUERY_KEY, eventId],
    queryFn: async () => (await productClient.reusable(eventId)).data,
    staleTime: 0,
});
