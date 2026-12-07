import {useMutation} from "@tanstack/react-query";
import {organizerClient} from "../api/organizer.client";
import {IdParam} from "../types";

export const useImportOrganizerPage = (organizerId: IdParam) => useMutation({
    mutationFn: ({urls, texts}: { urls: string[], texts: boolean }) => organizerClient.importPage(organizerId, urls, texts),
});
