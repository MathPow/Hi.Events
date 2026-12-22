import {useState} from "react";
import {plural, t} from "@lingui/macro";
import {Table} from "@mantine/core";
import {IdParam} from "../../../../../types.ts";
import {eventsSettingsClient} from "../../../../../api/event-settings.client.ts";
import {useGetDayLicenceSummary} from "../../../../../queries/useGetDayLicenceSummary.ts";
import {formatCurrency} from "../../../../../utilites/currency.ts";
import {downloadBinary} from "../../../../../utilites/download.ts";
import {showError} from "../../../../../utilites/notifications.tsx";
import {Pill} from "../../../../common/Pill";
import extra from "../EventSettings.module.scss";

// The licences of the event so far, and their list for the federation.
export const DayLicenceSummaryTable = ({eventId}: { eventId: IdParam }) => {
    const {data: summary} = useGetDayLicenceSummary(eventId, true);
    const [exporting, setExporting] = useState(false);

    if (!summary) {
        return null;
    }

    const exportCsv = async () => {
        setExporting(true);
        try {
            downloadBinary(await eventsSettingsClient.exportDayLicences(eventId), `licences-journalieres-${eventId}.csv`);
        } catch {
            showError(t`The day licences could not be exported. Please try again.`);
        } finally {
            setExporting(false);
        }
    };

    const rows: [string, string | number][] = [
        [t`Paid licences`, summary.paid_count],
        [t`Free licences, 12 and under`, summary.under_free_age_count],
        [t`Free licences, free registration`, summary.free_registration_count],
        [t`Exempt members`, summary.member_count],
        [t`Collected online`, formatCurrency(summary.total_collected, summary.currency)],
        [t`To hand over to Dehors (door sales, manual entries)`, formatCurrency(summary.total_owed, summary.currency)],
    ];

    return (
        <>
            <Table>
                <Table.Tbody>
                    {rows.map(([label, value]) => (
                        <Table.Tr key={label}>
                            <Table.Td>{label}</Table.Td>
                            <Table.Td ta="right" fw={700}>{value}</Table.Td>
                        </Table.Tr>
                    ))}
                </Table.Tbody>
            </Table>
            {summary.without_licence_count > 0 && (
                <p className={extra.underHint}>
                    {plural(summary.without_licence_count, {
                        one: "# participant registered before the day licence was turned on and has none.",
                        other: "# participants registered before the day licence was turned on and have none.",
                    })}
                </p>
            )}
            <p className={extra.underHint}>
                {t`The list holds what Athlétisme Québec receives about each participant. Those answers are erased 30 days after the event.`}
            </p>
            <Pill style={{alignSelf: 'flex-start'}} onClick={exportCsv} disabled={exporting}>{t`Export the licences (CSV)`}</Pill>
        </>
    );
};
