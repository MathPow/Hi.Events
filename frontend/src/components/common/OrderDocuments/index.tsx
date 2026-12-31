import {Anchor, Text} from "@mantine/core";
import {t} from "@lingui/macro";
import {JSONContent} from "@tiptap/core";
import {IconDownload} from "@tabler/icons-react";
import {AttendeeDocumentCopy, DocumentBlock, organizerDocumentClient} from "../../../api/organizerDocument.client.ts";
import {Attendee, IdParam} from "../../../types.ts";
import {relativeDate} from "../../../utilites/dates.ts";
import {downloadBinary} from "../../../utilites/download.ts";
import {showError} from "../../../utilites/notifications.tsx";
import {autoFieldLabel} from "../OrganizerDocument/blocks.ts";
import classes from "./OrderDocuments.module.scss";

interface OrderDocumentsProps {
    eventId: IdParam;
    copies: AttendeeDocumentCopy[];
    attendees: Attendee[];
}

const plainText = (content: JSONContent | undefined, autoValues: Partial<Record<string, string>>): string => {
    if (!content) {
        return '';
    }
    if (content.type === 'text') {
        return content.text ?? '';
    }
    if (content.type === 'field') {
        const key = String(content.attrs?.key ?? '');
        return autoValues[key] ?? autoFieldLabel(key);
    }
    const inner = (content.content ?? []).map(node => plainText(node, autoValues));
    return inner.join(content.type === 'doc' || content.type === 'bulletList' ? ' ' : '');
};

const filledRows = (copy: AttendeeDocumentCopy) => copy.blocks
    .filter((block: DocumentBlock) => block.type === 'field' || block.type === 'checkbox')
    .map((block: DocumentBlock) => {
        const answer = copy.answers?.[block.id];
        if (block.type === 'checkbox') {
            return {
                id: block.id,
                label: plainText(block.content, copy.auto_values ?? {}),
                value: answer === true ? t`Yes` : t`No`,
            };
        }
        return {
            id: block.id,
            label: block.label || t`Answer`,
            value: typeof answer === 'string' && answer.trim() !== '' ? answer.trim() : '—',
        };
    });

/**
 * Les documents de l'organisateur remplis pour chaque participant de la commande:
 * qui a signe, quand, et ce qui a ete repondu, avec la copie en PDF.
 */
export const OrderDocuments = ({eventId, copies, attendees}: OrderDocumentsProps) => {
    const attendeeName = (attendeeId: number) => {
        const attendee = attendees.find(a => a.id === attendeeId);
        return attendee ? `${attendee.first_name} ${attendee.last_name}` : '';
    };

    const download = async (copy: AttendeeDocumentCopy) => {
        try {
            const pdf = await organizerDocumentClient.attendeeCopyPdf(eventId, copy.attendee_id, copy.id);
            // Un nom de fichier, pas un texte a traduire.
            // eslint-disable-next-line lingui/no-unlocalized-strings
            downloadBinary(pdf, `${copy.title} - ${attendeeName(copy.attendee_id)}.pdf`);
        } catch {
            showError(t`The PDF could not be created. Please try again.`);
        }
    };

    return (
        <div className={classes.list}>
            {copies.map(copy => {
                const rows = copy.signed_at ? filledRows(copy) : [];
                const names = [copy.signer_name, copy.guardian_name].filter(Boolean).join(', ');

                return (
                    <div key={copy.id} className={classes.copy}>
                        <div className={classes.head}>
                            <div className={classes.titles}>
                                <Text fw={700}>{copy.title}</Text>
                                <Text size="sm" c="dimmed">
                                    {attendeeName(copy.attendee_id)}
                                    {' · '}
                                    {copy.signed_at
                                        ? <>{t`Signed by ${names}`} - {relativeDate(copy.signed_at)}</>
                                        : t`To print (sent with the ticket)`}
                                </Text>
                            </div>
                            <Anchor component="button" type="button" size="sm" className={classes.pdf} onClick={() => download(copy)}>
                                <IconDownload size={16}/> {t`Download PDF`}
                            </Anchor>
                        </div>
                        {rows.length > 0 && (
                            <dl className={classes.rows}>
                                {rows.map(row => (
                                    <div key={row.id} className={classes.row}>
                                        <dt>{row.label}</dt>
                                        <dd>{row.value}</dd>
                                    </div>
                                ))}
                            </dl>
                        )}
                    </div>
                );
            })}
        </div>
    );
};
