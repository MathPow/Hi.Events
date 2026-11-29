import {ApiTokensCard} from "../team/ApiTokensCard.tsx";
import classes from "../Settings.module.scss";

// « Jetons d'API »: the tokens and the address of the MCP server, for the agents and the other applications.
export const ApiTokensTab = () => (
    <div className={`${classes.grid} ${classes.gridTop}`}>
        <ApiTokensCard full/>
    </div>
);
