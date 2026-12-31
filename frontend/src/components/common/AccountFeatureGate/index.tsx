import {ReactNode} from "react";
import {Navigate} from "react-router";
import {AccountFeature} from "../../../types.ts";
import {useAccountFeature} from "../../../hooks/useAccountFeature.ts";

/** A page of a feature still in trial: an account without it goes back to `fallback`. */
export const AccountFeatureGate = ({feature, fallback, children}: {
    feature: AccountFeature,
    fallback: string,
    children: ReactNode,
}) => {
    const enabled = useAccountFeature(feature);

    if (enabled === undefined) {
        return null;
    }

    return enabled ? <>{children}</> : <Navigate to={fallback} replace/>;
};
