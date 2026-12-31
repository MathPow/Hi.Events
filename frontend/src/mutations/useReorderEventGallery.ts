import {useMutation} from "@tanstack/react-query";
import {IdParam} from "../types.ts";
import {eventsClient} from "../api/event.client.ts";

export const useReorderEventGallery = () => {
    return useMutation({
        mutationFn: ({eventId, imageIds}: {
            eventId: IdParam,
            imageIds: IdParam[],
        }) => eventsClient.reorderEventGallery(eventId, imageIds),
    });
}
