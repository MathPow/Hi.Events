import {FormEvent, useState} from "react";
import {ActionIcon, Button, Checkbox, Modal, Textarea, TextInput} from "@mantine/core";
import {IconX} from "@tabler/icons-react";
import {t} from "@lingui/macro";
import {IdParam} from "../../../../types.ts";
import {OrganizerPageSuggestion, SuggestedEvent, SuggestedPlace} from "../../../../api/organizer.client.ts";
import {useImportOrganizerPage} from "../../../../mutations/useImportOrganizerPage.ts";
import {socialPlatformLabel} from "./socialPlatforms.ts";
import {DraftImage, INFO_PARTS, ImportPart, STYLE_PARTS} from "./homepageDraft.ts";
import {ImagePicker} from "./ImagesSection.tsx";
import classes from "./OrganizerHomepageDesigner.module.scss";

export const MAX_IMPORT_URLS = 3;

const ALL_PARTS: ImportPart[] = [...INFO_PARTS, ...STYLE_PARTS, 'location', 'event'];

interface ImportFromUrlProps {
    organizerId: IdParam;
    disabled?: boolean;
    onApply: (suggestion: OrganizerPageSuggestion, parts: ImportPart[]) => Promise<void>;
}

const plainText = (html: string) => html.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();

const htmlText = (text: string) => text.split(/\n+/).map(line => line.trim()).filter(Boolean)
    .map(line => `<p>${line.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')}</p>`)
    .join('');

// What the organizer adds by hand when Instagram refuses to show the account.
type OwnPart = 'logo' | 'description';

const missingParts = (result: OrganizerPageSuggestion, allowed: ImportPart[]): OwnPart[] => result.instagram_refused
    ? (['logo', 'description'] as OwnPart[]).filter(part => allowed.includes(part) && !result[part])
    : [];

const errorMessage = (error: any): string => {
    const errors = error?.response?.data?.errors ?? {};
    const field = Object.keys(errors).find(key => key === 'urls' || key === 'url' || key.startsWith('urls.'));

    return (field ? errors[field]?.[0] : undefined)
        ?? error?.response?.data?.message
        ?? t`The page could not be read. Check the address and try again.`;
};

const placeText = (place: SuggestedPlace | null) =>
    place ? [place.venue, place.address, place.city].filter(Boolean).join(', ') : '';

// « 2027-11-20 11:00 » is the event's wall clock: shown as is, in the reader's language.
const wallClock = (value: string) => new Date(value.replace(' ', 'T')).toLocaleString(undefined, {
    dateStyle: 'long',
    timeStyle: 'short',
});

const foundParts = (result: OrganizerPageSuggestion, allowed: ImportPart[]): ImportPart[] => ([
    result.name && 'name',
    result.description && 'description',
    result.accent && 'accent',
    result.logo && 'logo',
    result.cover && 'cover',
    result.social_links.length > 0 && 'social',
    result.faqs.length > 0 && 'faqs',
    placeText(result.location) && 'location',
    result.event && 'event',
].filter((part): part is ImportPart => Boolean(part) && allowed.includes(part as ImportPart)));

// Up to three addresses, the server's suggestion and what the organizer keeps from it.
export const useImportFromUrl = (organizerId: IdParam) => {
    const importPage = useImportOrganizerPage(organizerId);
    const [urls, setUrls] = useState<string[]>(['']);
    const [suggestion, setSuggestion] = useState<OrganizerPageSuggestion | null>(null);
    const [shown, setShown] = useState<ImportPart[]>(ALL_PARTS);
    const [kept, setKept] = useState<ImportPart[]>([]);
    const [missing, setMissing] = useState<OwnPart[]>([]);

    const filled = urls.map(url => url.trim()).filter(Boolean);

    // Images and color only need no assistant turn.
    const analyze = (parts: ImportPart[] = ALL_PARTS) => {
        if (filled.length === 0) {
            return;
        }
        importPage.mutate({urls: filled, texts: parts.some(part => !STYLE_PARTS.includes(part))}, {
            onSuccess: (result) => {
                setSuggestion(result);
                setShown(parts);
                setKept(foundParts(result, parts));
                setMissing(missingParts(result, parts));
            },
        });
    };

    const toggle = (part: ImportPart) =>
        setKept(current => current.includes(part) ? current.filter(item => item !== part) : [...current, part]);

    const complete = (part: OwnPart, value: string | null) => {
        setSuggestion(current => current && {...current, [part]: value});
        setKept(current => [...current.filter(item => item !== part), ...(value ? [part] : [])]);
    };

    return {
        urls,
        setUrls,
        filled,
        analyze,
        suggestion,
        setSuggestion,
        shown,
        kept,
        toggle,
        missing,
        complete,
        isPending: importPage.isPending,
        error: importPage.isError ? errorMessage(importPage.error) : undefined,
    };
};

// One field per address, up to three: a website, an Instagram, an old ticketing page.
export const ImportUrlFields = ({urls, onChange, disabled, error, inputClassName}: {
    urls: string[],
    onChange: (urls: string[]) => void,
    disabled?: boolean,
    error?: string,
    inputClassName?: string,
}) => {
    const placeholders = [t`yourclub.com`, t`instagram.com/yourclub`, t`Your last event on Eventbrite, Zone4…`];

    return (
        <div className={classes.importUrls}>
            {urls.map((url, index) => (
                <TextInput
                    key={index}
                    className={inputClassName}
                    value={url}
                    onChange={(event) => onChange(urls.map((current, i) => i === index ? event.currentTarget.value : current))}
                    placeholder={placeholders[index]}
                    aria-label={t`Address of your website, Instagram or ticketing page`}
                    inputMode="url"
                    disabled={disabled}
                    error={index === urls.length - 1 ? error : undefined}
                    rightSection={urls.length > 1 && (
                        <ActionIcon variant="subtle" color="gray" aria-label={t`Remove this address`} disabled={disabled}
                                    onClick={() => onChange(urls.filter((_, i) => i !== index))}>
                            <IconX size={16}/>
                        </ActionIcon>
                    )}
                />
            ))}
            {urls.length < MAX_IMPORT_URLS && (
                <button type="button" className={classes.importAdd} disabled={disabled}
                        onClick={() => onChange([...urls, ''])}>
                    {t`+ Add another address`}
                </button>
            )}
        </div>
    );
};

const EventPreview = ({event}: { event: SuggestedEvent }) => {
    const priced = event.tickets.filter(ticket => ticket.price !== null).length;
    const unpriced = event.tickets.length - priced;

    return (
        <span className={classes.importEvent}>
            <span className={classes.importValue}><strong>{event.title}</strong></span>
            <span className={classes.importValue}>{wallClock(event.start)}</span>
            {placeText(event.location) && <span className={classes.importValue}>{placeText(event.location)}</span>}
            {priced > 0 && (
                <span className={classes.importValue}>
                    {event.tickets.filter(ticket => ticket.price !== null).map(ticket => `${ticket.title} (${ticket.price} $)`).join(', ')}
                </span>
            )}
            {event.moved_to_next_year && (
                <span className={classes.importWarning}>{t`This event is over: we moved it a year later, on the same day of the week. Check the date.`}</span>
            )}
            {(event.tickets.length === 0 || unpriced > 0) && (
                <span className={classes.importWarning}>{t`Some prices were not found: add the tickets yourself.`}</span>
            )}
        </span>
    );
};

const OwnParts = ({missing, onComplete}: {
    missing: OwnPart[],
    onComplete: (part: OwnPart, value: string | null) => void,
}) => {
    const [logo, setLogo] = useState<DraftImage>(null);
    const [text, setText] = useState('');

    return (
        <div className={classes.importOwn}>
            {missing.includes('logo') && (
                <ImagePicker
                    kind="logo"
                    label={t`Logo`}
                    recommendation={t`We recommend dimensions of 400px by 400px, and a maximum file size of 30MB`}
                    image={logo}
                    onChange={(image) => {
                        setLogo(image);
                        onComplete('logo', image?.url ?? null);
                    }}
                />
            )}
            {missing.includes('description') && (
                <Textarea
                    className={classes.field}
                    label={t`Introduction`}
                    placeholder={t`Who are you, and what do you organize?`}
                    autosize
                    minRows={3}
                    value={text}
                    onChange={(event) => {
                        setText(event.currentTarget.value);
                        onComplete('description', htmlText(event.currentTarget.value) || null);
                    }}
                />
            )}
        </div>
    );
};

// What was found, a checkbox per part, and what to know about it.
export const ImportSuggestionReview = ({suggestion, shown, kept, onToggle, missing, onComplete}: {
    suggestion: OrganizerPageSuggestion,
    shown: ImportPart[],
    kept: ImportPart[],
    onToggle: (part: ImportPart) => void,
    missing: OwnPart[],
    onComplete: (part: OwnPart, value: string | null) => void,
}) => {
    const platform = suggestion.platform;
    const rows = foundParts(suggestion, shown.filter(part => !missing.includes(part as OwnPart))).map(part => {
        const labels: Record<ImportPart, string> = {
            name: t`Name`,
            description: t`Introduction`,
            accent: t`Accent color`,
            logo: t`Logo`,
            cover: t`Cover image`,
            social: t`Social networks`,
            faqs: t`FAQ`,
            location: t`Location`,
            event: t`Draft event`,
        };
        const faqCount = suggestion.faqs.length;
        const preview = {
            name: <span className={classes.importValue}>{suggestion.name}</span>,
            description: <span className={classes.importValue} data-clamp>{plainText(suggestion.description ?? '')}</span>,
            accent: (
                <span className={classes.importValue}>
                    <span className={classes.importSwatch} style={{background: suggestion.accent ?? undefined}}/>
                    {suggestion.accent}
                </span>
            ),
            logo: <img className={classes.importLogo} src={suggestion.logo ?? undefined} alt=""/>,
            cover: <img className={classes.importCover} src={suggestion.cover ?? undefined} alt=""/>,
            social: (
                <span className={classes.importValue}>
                    {suggestion.social_links.map(link => suggestion.instagram_refused && link.platform === 'instagram'
                        ? `${socialPlatformLabel(link.platform)} (@${link.handle})`
                        : socialPlatformLabel(link.platform)).join(', ')}
                </span>
            ),
            faqs: <span className={classes.importValue}>{t`${faqCount} questions`}</span>,
            location: <span className={classes.importValue}>{placeText(suggestion.location)}</span>,
            event: suggestion.event ? <EventPreview event={suggestion.event}/> : null,
        }[part];

        return (
            <label key={part} className={classes.importRow}>
                <Checkbox checked={kept.includes(part)} onChange={() => onToggle(part)} color="var(--dehors-brun)"/>
                <span className={classes.importLabel}>{labels[part]}</span>
                {preview}
            </label>
        );
    });

    return (
        <>
            {suggestion.instagram_refused && (
                <p className={classes.importNote}>
                    {missing.length > 0
                        ? t`Instagram isn't letting us read this account right now. We kept its link: add the rest here, or skip it for now.`
                        : t`Instagram isn't letting us read this account right now. We kept its link.`}
                </p>
            )}
            {rows.length === 0 ? missing.length === 0 && (
                <p className={classes.importNote}>{t`Nothing usable was found on this page.`}</p>
            ) : (
                <div className={classes.importRows}>{rows}</div>
            )}

            {missing.length > 0 && <OwnParts missing={missing} onComplete={onComplete}/>}

            {suggestion.skipped.map(({url, reason}) => (
                <p key={url} className={classes.importNote}>{t`Could not read ${url}: ${reason}`}</p>
            ))}
            {platform && (
                <p className={classes.importNote}>
                    {t`This page is hosted by ${platform}: its logo, color and networks were left out. Complete what is missing yourself.`}
                </p>
            )}
            {!platform && suggestion.limited && !suggestion.instagram_refused && (
                <p className={classes.importNote}>
                    {suggestion.source === 'instagram'
                        ? t`Without an account, Instagram only shows the profile picture and the bio: complete the text yourself.`
                        : t`This page shows little text: complete what is missing yourself.`}
                </p>
            )}
            {!suggestion.written_by_assistant && suggestion.description && !missing.includes('description') && (
                <p className={classes.importNote}>{t`The texts are taken as is from the page.`}</p>
            )}
        </>
    );
};

// « Style », « Infos » or both: asked before reading, so images alone cost no assistant turn.
const ImportChoiceModal = ({opened, onClose, onChoose}: {
    opened: boolean,
    onClose: () => void,
    onChoose: (parts: ImportPart[]) => void,
}) => {
    const choices: { parts: ImportPart[], title: string, detail: string, filled?: boolean }[] = [
        {parts: STYLE_PARTS, title: t`Style`, detail: t`Logo, cover image and color`},
        {parts: INFO_PARTS, title: t`Info`, detail: t`Name, introduction, networks and FAQ`},
        {parts: [...STYLE_PARTS, ...INFO_PARTS], title: t`Both`, detail: t`Everything we find`, filled: true},
    ];

    return (
        <Modal opened={opened} onClose={onClose} centered size="md" radius="lg"
               title={<span className={classes.importChoiceTitle}>{t`What should we fill in?`}</span>}>
            <div className={classes.importChoices}>
                {choices.map(choice => (
                    <Button
                        key={choice.title}
                        className={`${classes.button} ${choice.filled ? classes.buttonFilled : classes.buttonOutline} ${classes.importChoice}`}
                        onClick={() => onChoose(choice.parts)}
                    >
                        <span className={classes.importChoiceText}>
                            <span>{choice.title}</span>
                            <span className={classes.importChoiceDetail}>{choice.detail}</span>
                        </span>
                    </Button>
                ))}
            </div>
        </Modal>
    );
};

// « Remplir depuis votre site ou votre Instagram »: the server reads the pages, the assistant writes
// the texts, and what the organizer keeps goes into the draft. Nothing is published here.
export const ImportFromUrl = ({organizerId, disabled, onApply}: ImportFromUrlProps) => {
    const {urls, setUrls, filled, analyze, suggestion, setSuggestion, shown, kept, toggle, missing, complete, isPending, error} = useImportFromUrl(organizerId);
    const [choosing, setChoosing] = useState(false);
    const [applying, setApplying] = useState(false);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (filled.length > 0) {
            setChoosing(true);
        }
    };

    const apply = async () => {
        if (!suggestion) {
            return;
        }
        setApplying(true);
        try {
            await onApply(suggestion, kept);
            setSuggestion(null);
            setUrls(['']);
        } finally {
            setApplying(false);
        }
    };

    return (
        <section className={`${classes.section} ${classes.importCard}`}>
            <div className={classes.importHeader}>
                <span className={classes.pastille}>
                    <img src="/interface/admin/ma-page/globe.svg" alt=""/>
                </span>
                <span className={classes.sectionText}>
                    <span className={classes.sectionTitle}>{t`Fill from your website or Instagram`}</span>
                    <span className={classes.sectionSubtitle}>
                        {t`Up to three addresses. We suggest a name, a text, a color, images and your networks. You choose what to keep.`}
                    </span>
                </span>
            </div>

            <div className={classes.sectionBody}>
                {!suggestion && (
                    <form className={classes.importForm} onSubmit={submit}>
                        <ImportUrlFields urls={urls} onChange={setUrls} disabled={disabled || isPending} error={error}
                                         inputClassName={`${classes.field} ${classes.importInput}`}/>
                        <Button
                            type="submit"
                            className={`${classes.button} ${classes.buttonFilled}`}
                            loading={isPending}
                            disabled={disabled || filled.length === 0}
                        >
                            {t`Analyze`}
                        </Button>
                    </form>
                )}

                {isPending && (
                    <p className={classes.importNote}>{t`Reading the page… This can take up to 30 seconds.`}</p>
                )}

                {suggestion && (
                    <>
                        <ImportSuggestionReview suggestion={suggestion} shown={shown} kept={kept} onToggle={toggle}
                                                missing={missing} onComplete={complete}/>

                        <div className={classes.importActions}>
                            <Button
                                className={`${classes.button} ${classes.buttonFilled}`}
                                onClick={apply}
                                loading={applying}
                                disabled={kept.length === 0 || disabled}
                            >
                                {t`Add to my draft`}
                            </Button>
                            <button type="button" className={classes.textButton}
                                    onClick={() => setSuggestion(null)} disabled={applying}>
                                {t`Cancel`}
                            </button>
                        </div>
                        <p className={classes.importNote}>{t`Nothing is published: check the preview, then publish.`}</p>
                    </>
                )}
            </div>

            <ImportChoiceModal
                opened={choosing}
                onClose={() => setChoosing(false)}
                onChoose={(parts) => {
                    setChoosing(false);
                    analyze(parts);
                }}
            />
        </section>
    );
};
