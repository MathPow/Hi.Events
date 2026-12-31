import {AccountFeature} from "../types.ts";
import {useGetAccount} from "../queries/useGetAccount.ts";

/** Whether the account can use a feature still in trial; undefined while the account loads. */
export const useAccountFeature = (feature: AccountFeature): boolean | undefined => {
    const {data: account} = useGetAccount();

    return account ? !!account.features?.includes(feature) : undefined;
};
