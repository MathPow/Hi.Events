import {ClipboardEvent, DragEvent, FormEvent, useCallback, useEffect, useLayoutEffect, useRef, useState} from "react";
import {createPortal} from "react-dom";
import {Loader} from "@mantine/core";
import {
    IconArrowUp,
    IconChevronDown,
    IconFileText,
    IconPaperclip,
    IconPlayerStopFilled,
    IconRefresh,
    IconX,
} from "@tabler/icons-react";
import {t} from "@lingui/macro";
import {useGetMe} from "../../../queries/useGetMe.ts";
import {Answer, useAnswerLink} from "./Answer.tsx";
import {type Attachment, ATTACHMENT_ACCEPT, type AttachmentSummary, MAX_ATTACHMENTS, readAttachments} from "./attachments.ts";
import {useAssistantConversation} from "./useAssistantConversation.ts";
import {SHAPE_HEIGHT, useDockShape} from "./useDockShape.ts";
import {onAssistantToggle, publishAssistantState, takeOpenRequest} from "../../../utilites/assistantEvents.ts";
import classes from "./Assistant.module.scss";

/**
 * The organizer assistant: a field at the bottom center of every back-office page, whose
 * conversation unfolds above it (like Colonify's). It reads the ticketing API and changes it, right
 * away or on a click when the change matters more (approvalPolicy.ts), and takes files: photos,
 * logos, PDFs, a brand kit (attachments.ts). The conversation lasts as long as the tab. Conversation
 * in useAssistantConversation.ts, calls and tools in assistant.ts, backend in AssistantTurnAction.
 */

// Mounted once for every back-office page, in the browser only (see router.tsx).
const Assistant = () => {
    const {data: me} = useGetMe();

    return me?.id ? <AssistantPanel userId={String(me.id)}/> : null;
};

export default Assistant;

// With the phone's tab bar, the dock only shows open, from the bar's « Assistant » tab.
const hasTabBar = () => window.matchMedia("(max-width: 767px)").matches && !!document.querySelector("[data-assistant-tab]");

const FileChip = ({file, onRemove}: { file: AttachmentSummary; onRemove?: () => void }) => {
    const {name} = file;
    return (
        <li className={classes.file}>
            {file.preview ? <img src={file.preview} alt=""/> : <IconFileText size={18} aria-hidden/>}
            <span title={name}>{name}</span>
            {onRemove && (
                <button type="button" onClick={onRemove} aria-label={t`Remove ${name}`}>
                    <IconX size={14}/>
                </button>
            )}
        </li>
    );
};

const AssistantPanel = ({userId}: { userId: string }) => {
    const [open, setOpen] = useState(takeOpenRequest);
    const [input, setInput] = useState("");
    const [attachments, setAttachments] = useState<Attachment[]>([]);
    const [problems, setProblems] = useState<string[]>([]);
    const [reading, setReading] = useState(false);
    const [dragging, setDragging] = useState(false);
    const thread = useRef<HTMLDivElement>(null);
    const textarea = useRef<HTMLTextAreaElement>(null);
    const picker = useRef<HTMLInputElement>(null);
    const {root, field, tray, shape, glass, mounted} = useDockShape(open);
    const link = useAnswerLink();
    const {
        status, statusFailed, refreshStatus, ready, canSend, running, awaitingAnswer, bubbles,
        send, canAttach, stop, reset, decide, respond,
    } = useAssistantConversation({userId});

    const suggestions = [
        t`How are ticket sales going for my next event?`,
        t`Which orders are waiting for an offline payment?`,
        t`Create a 15% promo code for my next event.`,
    ];
    const hasDraft = !!input.trim() || attachments.length > 0;

    const fold = useCallback(() => {
        setOpen(false);
        textarea.current?.blur();
    }, []);

    // The « Assistant » tab of the phone's tab bar opens and closes it, and shows its state.
    useEffect(() => onAssistantToggle(() => setOpen((value) => !value)), []);
    useEffect(() => {
        publishAssistantState({available: true, open, busy: running});
    }, [open, running]);
    useEffect(() => () => publishAssistantState({available: false, open: false, busy: false}), []);

    // Key and remaining turns: the field is there from the start, then at each opening.
    useEffect(() => {
        refreshStatus();
    }, [open, refreshStatus]);

    // A click outside folds the conversation. The phone's tab does it by itself.
    useEffect(() => {
        if (!open) {
            return;
        }
        const onDown = ({target}: MouseEvent) => {
            if (target instanceof Element && !root.current?.contains(target) && !target.closest("[data-assistant-tab]")) {
                setOpen(false);
            }
        };
        // An approved change takes its button away, and the focus with it: Escape still folds.
        const onKey = ({key}: KeyboardEvent) => {
            const {activeElement} = document;
            if (key === "Escape" && (activeElement === document.body || root.current?.contains(activeElement))) {
                fold();
            }
        };
        document.addEventListener("mousedown", onDown);
        document.addEventListener("keydown", onKey);
        return () => {
            document.removeEventListener("mousedown", onDown);
            document.removeEventListener("keydown", onKey);
        };
    }, [open, root, fold]);

    // Folding, the conversation can no longer be reached with the keyboard.
    useLayoutEffect(() => {
        if (tray.current) {
            tray.current.inert = !open;
        }
    }, [open, mounted, tray]);

    // Opens on the latest answer, then follows it while scrolled to the bottom.
    useLayoutEffect(() => {
        if (mounted && thread.current) {
            thread.current.scrollTop = thread.current.scrollHeight;
        }
    }, [mounted]);
    useEffect(() => {
        const el = thread.current;
        if (el && el.scrollHeight - el.scrollTop - el.clientHeight < 160) {
            el.scrollTop = el.scrollHeight;
        }
    }, [bubbles]);

    // The input grows with the text.
    useEffect(() => {
        const el = textarea.current;
        if (!el) {
            return;
        }
        el.style.height = "auto";
        el.style.height = `${Math.min(el.scrollHeight, 160)}px`;
    }, [input]);

    const newConversation = () => {
        reset();
        setInput("");
        setAttachments([]);
        setProblems([]);
        if (!hasTabBar()) {
            textarea.current?.focus();
        }
    };

    const attach = async (list: FileList | null) => {
        const files = [...(list ?? [])];
        if (!files.length || reading || !ready) {
            return;
        }
        setOpen(true);
        setReading(true);
        setProblems([]);
        const read = await readAttachments(files, MAX_ATTACHMENTS - attachments.length);
        const next = [...attachments, ...read.attachments];
        if (canAttach(next)) {
            setAttachments(next);
            setProblems(read.problems);
        } else {
            setProblems([t`These files are too heavy for this conversation. Send fewer, or start a new conversation.`]);
        }
        setReading(false);
    };

    const submit = (text: string) => {
        if ((!text.trim() && !attachments.length) || !canSend || reading) {
            return;
        }
        setOpen(true);
        setInput("");
        setAttachments([]);
        setProblems([]);
        // The phone's keyboard leaves the room to the answer.
        if (hasTabBar()) {
            textarea.current?.blur();
        }
        send(text, attachments);
    };

    // While typing on a phone, losing the focus moves the dock: the button would slip away mid-press.
    const keepFocus = (event: MouseEvent) => {
        if (document.activeElement === textarea.current && (event.target as Element).closest("button, a, summary")) {
            event.preventDefault();
        }
    };

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();
        submit(input);
    };

    const onPaste = (event: ClipboardEvent) => {
        // Word and Excel also put a picture of the copied text: the text wins.
        if (event.clipboardData.files.length && !event.clipboardData.types.includes("text/plain")) {
            event.preventDefault();
            attach(event.clipboardData.files);
        }
    };

    const onDragOver = (event: DragEvent) => {
        if (event.dataTransfer.types.includes("Files")) {
            event.preventDefault();
            setDragging(true);
        }
    };

    const onDrop = (event: DragEvent) => {
        event.preventDefault();
        setDragging(false);
        attach(event.dataTransfer.files);
    };

    return createPortal(
        <>
            <div className={classes.scrim} data-open={open} aria-hidden/>
            <div className={classes.dock} data-assistant-dock data-open={open} data-busy={running}>
                <div ref={root} className={classes.root}
                     onMouseDown={(e) => keepFocus(e.nativeEvent)}
                     onDragOver={onDragOver} onDrop={onDrop}
                     onDragLeave={(e) => !e.currentTarget.contains(e.relatedTarget as Node | null) && setDragging(false)}>
                    <div ref={glass} className={classes.glass} aria-hidden/>
                    <svg ref={shape} className={classes.shape} height={SHAPE_HEIGHT} data-dragging={dragging} aria-hidden>
                        <path/>
                    </svg>

                    {mounted && (
                        <div ref={tray} className={classes.tray}>
                            <section className={classes.conversation} aria-label={t`Assistant`}>
                                <div className={classes.header}>
                                    <strong className={classes.title}>{t`Assistant`}</strong>
                                    {status && !status.over_weekly_budget && status.remaining <= 20 && (
                                        <span className={classes.remaining}>{t`${status.remaining} requests left today`}</span>
                                    )}
                                    {bubbles.length > 0 && (
                                        <button type="button" className={classes.iconButton} onClick={newConversation}
                                                title={t`New conversation`} aria-label={t`New conversation`}>
                                            <IconRefresh size={18}/>
                                        </button>
                                    )}
                                    <button type="button" className={classes.iconButton} onClick={fold}
                                            title={t`Close the assistant`} aria-label={t`Close the assistant`}>
                                        <IconChevronDown size={18}/>
                                    </button>
                                </div>

                                <div ref={thread} className={classes.thread} aria-live="polite">
                                    {statusFailed && <p className={classes.error}>{t`The assistant can't be reached right now.`}</p>}
                                    {status && !status.ready && <p className={classes.error}>{t`The assistant is not available yet.`}</p>}
                                    {status?.ready && status.remaining <= 0 && (
                                        <p className={classes.error}>
                                            {status.over_weekly_budget
                                                ? t`The assistant has used its budget for this week on this account. It will be back on Monday.`
                                                : t`The assistant has reached its daily limit for this account. It will be back tomorrow.`}
                                        </p>
                                    )}
                                    {bubbles.length === 0 && (
                                        <div className={classes.empty}>
                                            <p>{t`Tell me what to change, or send me your logo, your photos, a poster or your documents: I put them in place. For money, emails and deletions, I ask you first.`}</p>
                                            <button type="button" className={classes.suggestion} disabled={!ready}
                                                    onClick={() => picker.current?.click()}>
                                                <IconPaperclip size={16} aria-hidden/> {t`Add my logo, my photos or my brand kit`}
                                            </button>
                                            {suggestions.map((s) => (
                                                <button key={s} type="button" className={classes.suggestion} disabled={!ready}
                                                        onClick={() => submit(s)}>
                                                    {s}
                                                </button>
                                            ))}
                                        </div>
                                    )}
                                    {bubbles.map((b) => b.role === "user" ? (
                                        <div key={b.id} className={classes.question}>
                                            {b.files && (
                                                <ul className={classes.files}>
                                                    {b.files.map((file) => <FileChip key={file.id} file={file}/>)}
                                                </ul>
                                            )}
                                            {b.text}
                                        </div>
                                    ) : (
                                        <Answer key={b.id} bubble={b} link={link} decide={decide} respond={respond}/>
                                    ))}
                                    <p className={classes.disclaimer}>{t`The assistant can make mistakes: check its answers.`}</p>
                                </div>
                            </section>
                        </div>
                    )}

                    <form ref={field} className={classes.field} onSubmit={onSubmit}>
                        {(attachments.length > 0 || reading) && (
                            <ul className={classes.files}>
                                {attachments.map((file) => (
                                    <FileChip key={file.id} file={file}
                                              onRemove={() => setAttachments((list) => list.filter(({id}) => id !== file.id))}/>
                                ))}
                                {reading && <li className={classes.file}><Loader size={14} color="currentColor"/> {t`Reading…`}</li>}
                            </ul>
                        )}
                        {problems.length > 0 && (
                            <div className={classes.problems} role="alert">
                                {problems.map((problem) => <p key={problem} className={classes.error}>{problem}</p>)}
                            </div>
                        )}
                        <div className={classes.fieldRow}>
                            <img className={classes.mascot} src={'/interface/admin/stagiaire.svg'} width={21} height={24} alt="" aria-hidden/>
                            <textarea ref={textarea} rows={1} value={input} disabled={!ready}
                                      placeholder={dragging
                                          ? t`Drop your files here`
                                          : awaitingAnswer ? t`Write your answer…` : t`Write your request…`}
                                      aria-label={t`Your request`}
                                      onFocus={() => setOpen(true)}
                                      onClick={() => setOpen(true)}
                                      onPaste={onPaste}
                                      onChange={(e) => setInput(e.target.value)}
                                      onKeyDown={(e) => {
                                          if (e.key === "Enter" && !e.shiftKey && !e.nativeEvent.isComposing) {
                                              e.preventDefault();
                                              submit(input);
                                          }
                                      }}/>
                            <input ref={picker} type="file" multiple hidden accept={ATTACHMENT_ACCEPT}
                                   onChange={(e) => {
                                       attach(e.currentTarget.files);
                                       e.currentTarget.value = "";
                                   }}/>
                            <button type="button" className={classes.iconButton} disabled={!ready || reading}
                                    onClick={() => picker.current?.click()}
                                    title={t`Add photos or files`} aria-label={t`Add photos or files`}>
                                <IconPaperclip size={19}/>
                            </button>
                            {running && !(awaitingAnswer && hasDraft) ? (
                                <button type="button" className={classes.send} onClick={stop}
                                        title={t`Stop`} aria-label={t`Stop`}>
                                    <IconPlayerStopFilled size={16}/>
                                </button>
                            ) : (
                                <button type="submit" className={classes.send} disabled={!hasDraft || !ready || reading}
                                        title={t`Send`} aria-label={t`Send`}>
                                    <IconArrowUp size={18}/>
                                </button>
                            )}
                        </div>
                    </form>
                </div>
            </div>
        </>,
        document.body,
    );
};
