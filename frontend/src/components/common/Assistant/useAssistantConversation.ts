import {useCallback, useEffect, useRef, useState} from "react";
import {useNavigate} from "react-router";
import {useQueryClient} from "@tanstack/react-query";
import {t} from "@lingui/macro";
import {useLingui} from "@lingui/react";
import {
    addQuestion,
    addText,
    ApiMessage,
    Approval,
    AssistantStatus,
    Block,
    breakText,
    Bubble,
    changeApi,
    Question,
    fetchStatus,
    IMAGE_PLACES,
    importDocument,
    load,
    modelTurn,
    newId,
    PANEL_CONVERSATION,
    readApi,
    readLabel,
    repair,
    save,
    TicketingUnavailableError,
    uploadImage,
    withContext,
} from "./assistant.ts";
import {needsApproval} from "./approvalPolicy.ts";
import {type Attachment, type AttachmentSummary, fitsConversation} from "./attachments.ts";
import {requestPageRefresh} from "../../layouts/AppLayout/pageRefresh.ts";

/**
 * A conversation with the assistant: the model's turns, the tools run in the browser and the
 * changes, done right away or waiting for approval (approvalPolicy). Used by the panel (index.tsx)
 * and by the help center, where the answer shows under the question (routes/help/AskAssistant).
 */

export type AssistantBubble = Extract<Bubble, { role: "assistant" }>;

/** The person's answer to a question, with the files sent along. */
type Reply = { text: string; attachments: Attachment[] };

const MAX_TURNS = 25;

const summaryOf = ({id, name, kind, preview}: Attachment): AttachmentSummary => ({id, name, kind, preview});

export const errorText = (error: unknown) => (error instanceof Error ? error.message : String(error));

export const useAssistantConversation = ({userId, storageKey = PANEL_CONVERSATION, canOpenPages = true}: {
    userId: string;
    // Where the conversation is kept for the tab's life (sessionStorage).
    storageKey?: string;
    // The panel follows the person from page to page. The help center's answer lives on its
    // page: there the assistant gives a link instead of opening another page.
    canOpenPages?: boolean;
}) => {
    const [status, setStatus] = useState<AssistantStatus | null>(null);
    const [statusFailed, setStatusFailed] = useState(false);
    const [start] = useState(() => load(userId, storageKey));
    const [api, setApi] = useState<ApiMessage[]>(start.api);
    const [bubbles, setBubbles] = useState<Bubble[]>(start.bubbles);
    const [running, setRunning] = useState(false);
    const controller = useRef<AbortController | null>(null);
    const decisions = useRef(new Map<string, (yes: boolean) => void>());
    // The questions waiting for an answer, oldest first: the composer answers the first one.
    const answers = useRef(new Map<string, (reply: Reply | null) => void>());
    // The files sent in this conversation, for the tools that put them in place.
    const files = useRef(new Map<string, Attachment>());
    const [awaiting, setAwaiting] = useState<string[]>([]);
    const navigate = useNavigate();
    const queryClient = useQueryClient();
    const {i18n} = useLingui();

    useEffect(() => {
        if (!running) {
            save(userId, api, bubbles, storageKey);
        }
    }, [userId, api, bubbles, running, storageKey]);

    // Leaving the page stops the answer under way (the panel itself never leaves).
    useEffect(() => () => controller.current?.abort(), []);

    // Key and remaining turns.
    const refreshStatus = useCallback(() => {
        fetchStatus()
            .then((s) => {
                setStatus(s);
                setStatusFailed(false);
            })
            .catch(() => setStatusFailed(true));
    }, []);

    const ready = !!status?.ready && status.remaining > 0;
    const canSend = ready && (!running || awaiting.length > 0);

    const stop = () => controller.current?.abort();

    const reset = () => {
        controller.current?.abort();
        files.current.clear();
        setApi([]);
        setBubbles([]);
    };

    const decide = (id: string, yes: boolean) => decisions.current.get(id)?.(yes);

    // A choice, a written answer, or null to skip the question.
    const respond = (id: string, answer: string | null) =>
        answers.current.get(id)?.(answer === null ? null : {text: answer, attachments: []});

    // False when the files no longer fit in the conversation: nothing was sent.
    const canAttach = (attachments: Attachment[]) => fitsConversation(api, attachments);

    const send = async (raw: string, attachments: Attachment[] = []) => {
        const text = raw.trim();
        if ((!text && !attachments.length) || !canSend) {
            return;
        }
        attachments.forEach((attachment) => files.current.set(attachment.id, attachment));
        if (awaiting.length) {
            answers.current.get(awaiting[0])?.({text, attachments});
            return;
        }
        const answerId = newId();
        setBubbles((list) => [
            ...list,
            {id: newId(), role: "user", text, ...(attachments.length ? {files: attachments.map(summaryOf)} : {})},
            {id: answerId, role: "assistant", pieces: [], thinking: "", steps: [], running: true},
        ]);
        const update = (f: (b: AssistantBubble) => AssistantBubble) =>
            setBubbles((list) => list.map((b) => (b.id === answerId && b.role === "assistant" ? f(b) : b)));
        const updateApproval = (id: string, fields: Partial<Approval>) =>
            update((b) => ({...b, pieces: b.pieces.map((p) => (p.type === "approval" && p.id === id ? {...p, ...fields} : p))}));
        const updateQuestion = (id: string, fields: Partial<Question>) =>
            update((b) => ({...b, pieces: b.pieces.map((p) => (p.type === "question" && p.id === id ? {...p, ...fields} : p))}));
        const updateStep = (id: string, state: "ok" | "error") =>
            update((b) => ({...b, steps: b.steps.map((s) => (s.id === id ? {...s, state} : s))}));

        const ctrl = new AbortController();
        controller.current = ctrl;
        setRunning(true);
        // One change at a time: two updates of the same settings sent together would undo each other.
        let lastChange = Promise.resolve();

        const execute = async (call: Block): Promise<Block> => {
            const toolInput = (call.input ?? {}) as Record<string, unknown>;
            const result = (content: string | Block[], isError = false): Block => ({
                type: "tool_result", tool_use_id: call.id, content, ...(isError ? {is_error: true} : {}),
            });

            if (call.name === "lire_billetterie") {
                const id = newId();
                update((b) => ({...b, steps: [...b.steps, {id, label: readLabel(toolInput.chemin), state: "running"}]}));
                try {
                    const response = await readApi(toolInput.chemin, ctrl.signal);
                    updateStep(id, "ok");
                    return result(response);
                } catch (error) {
                    updateStep(id, "error");
                    return result(errorText(error), true);
                }
            }

            if (call.name === "ouvrir_page") {
                const path = typeof toolInput.chemin === "string" ? toolInput.chemin : "";
                if (!/^\/(manage|account)(\/|$)/.test(path)) {
                    return result("Le chemin doit commencer par /manage ou /account.", true);
                }
                if (!canOpenPages) {
                    return result(`Page non ouverte : la personne lit votre réponse dans le centre d'aide, sous sa question, et la perdrait en changeant de page. Donnez-lui plutôt le lien dans votre réponse, en Markdown : [nom de la page](${path}).`, true);
                }
                update((b) => ({...b, steps: [...b.steps, {id: newId(), label: t`Opening ${path}`, state: "ok"}]}));
                navigate(path);
                return result("Page ouverte.");
            }

            if (call.name === "poser_question") {
                const choices = (Array.isArray(toolInput.choix) ? toolInput.choix : [])
                    .map((choice) => (choice ?? {}) as Record<string, unknown>)
                    .filter((choice) => typeof choice.libelle === "string" && choice.libelle.trim())
                    .map((choice) => ({
                        label: String(choice.libelle),
                        ...(typeof choice.detail === "string" && choice.detail ? {detail: choice.detail} : {}),
                    }));
                const question: Question = {
                    type: "question",
                    id: String(call.id),
                    question: String(toolInput.question ?? ""),
                    choices,
                    state: "waiting",
                };
                update((b) => ({...b, pieces: [...b.pieces, question]}));
                setAwaiting((list) => [...list, question.id]);
                const reply = await new Promise<Reply | null>((resolve) => {
                    answers.current.set(question.id, resolve);
                    ctrl.signal.addEventListener("abort", () => resolve(null), {once: true});
                });
                answers.current.delete(question.id);
                setAwaiting((list) => list.filter((id) => id !== question.id));

                if (ctrl.signal.aborted) {
                    updateQuestion(question.id, {state: "cancelled"});
                    return result("Annulé : la personne a arrêté la réponse.", true);
                }
                if (reply === null) {
                    updateQuestion(question.id, {state: "skipped"});
                    return result("La personne a passé la question sans répondre. Fais au mieux sans redemander la même chose.");
                }
                const {text: answer, attachments: sent} = reply;
                updateQuestion(question.id, {state: "answered", answer: [answer, ...sent.map(({name}) => name)].filter(Boolean).join(", ")});
                const chosen = choices.some((choice) => choice.label === answer);
                const said = chosen
                    ? `La personne a choisi : « ${answer} ».`
                    : answer ? `La personne a écrit sa propre réponse : « ${answer} ».` : "La personne a répondu avec ses fichiers.";
                return result(sent.length
                    ? [...sent.flatMap(({blocks}) => blocks), {type: "text", text: said}]
                    : said);
            }

            // A change: done right away when it is easy to put back, otherwise once the person approves it.
            const change = async (
                details: Pick<Approval, "method" | "path" | "body" | "file">,
                direct: boolean,
                apply: (approval: Approval) => Promise<string>,
            ): Promise<Block> => {
                const approval: Approval = {
                    ...details,
                    type: "approval",
                    id: String(call.id),
                    summary: String(toolInput.resume ?? ""),
                    direct,
                    state: direct ? "sending" : "waiting",
                };
                update((b) => ({...b, pieces: [...b.pieces, approval]}));
                // The person's answer on the card: approve or refuse, then try again or give up.
                const decision = async () => {
                    const yes = await new Promise<boolean>((resolve) => {
                        decisions.current.set(approval.id, resolve);
                        ctrl.signal.addEventListener("abort", () => resolve(false), {once: true});
                    });
                    decisions.current.delete(approval.id);
                    return yes;
                };
                const cancelled = () => {
                    updateApproval(approval.id, {state: "cancelled", message: undefined});
                    return result("Annulé : la personne a arrêté la réponse.", true);
                };

                const yes = direct || await decision();
                if (ctrl.signal.aborted) {
                    return cancelled();
                }
                if (!yes) {
                    updateApproval(approval.id, {state: "refused"});
                    return result("La personne a refusé cette modification. Rien n'a changé.", true);
                }
                for (; ;) {
                    updateApproval(approval.id, {state: "sending", message: undefined});
                    const previousChange = lastChange;
                    let finished = () => {};
                    lastChange = new Promise<void>((resolve) => {
                        finished = resolve;
                    });
                    try {
                        await previousChange;
                        if (ctrl.signal.aborted) {
                            return cancelled();
                        }
                        const response = await apply(approval);
                        updateApproval(approval.id, {state: "done"});
                        // The page in view starts again from the fresh data, right away, and flashes.
                        queryClient.invalidateQueries().then(requestPageRefresh, requestPageRefresh);
                        return result(response);
                    } catch (error) {
                        if (!(error instanceof TicketingUnavailableError)) {
                            updateApproval(approval.id, {state: "error", message: errorText(error)});
                            return result(errorText(error), true);
                        }
                        // Not the ticketing's answer: the person can try again once it's back.
                        finished();
                        updateApproval(approval.id, {state: "unreachable", message: errorText(error)});
                        const retry = await decision();
                        if (ctrl.signal.aborted) {
                            return cancelled();
                        }
                        if (!retry) {
                            updateApproval(approval.id, {state: "error", message: errorText(error)});
                            return result(`${errorText(error)}\nLa billetterie ne répondait pas; la personne a abandonné cette modification. Rien n'a changé.`, true);
                        }
                    } finally {
                        finished();
                    }
                }
            };

            if (call.name === "modifier_billetterie") {
                const methods = ["POST", "PUT", "PATCH", "DELETE"] as const;
                const details = {
                    method: methods.find((m) => m === toolInput.methode) ?? "POST",
                    path: String(toolInput.chemin ?? ""),
                    body: toolInput.corps,
                };
                return change(details, !needsApproval(details), changeApi);
            }

            if (call.name === "placer_image" || call.name === "importer_document") {
                const file = files.current.get(String(toolInput.piece ?? ""));
                const entityId = Number(toolInput.id);
                if (!file) {
                    return result("Cette pièce jointe n'est plus là (page rechargée, ou identifiant inconnu) : demande à la personne de la joindre de nouveau.", true);
                }
                if (!Number.isInteger(entityId) || entityId <= 0) {
                    return result("L'identifiant (id) doit être un nombre.", true);
                }
                if (call.name === "importer_document") {
                    if (file.kind !== "pdf") {
                        return result("Seul un PDF s'importe dans Documents.", true);
                    }
                    return change({method: "POST", path: `/organizers/${entityId}/documents/import`, file: summaryOf(file)}, true,
                        () => importDocument(file, entityId));
                }
                const place = String(toolInput.emplacement ?? "");
                if (file.kind !== "image" || !Object.hasOwn(IMAGE_PLACES, place)) {
                    return result(`Il faut une image et un emplacement parmi : ${Object.keys(IMAGE_PLACES).join(", ")}.`, true);
                }
                return change({method: "POST", path: "/images", file: summaryOf(file)}, true,
                    () => uploadImage(file, IMAGE_PLACES[place], entityId));
            }

            return result(`Outil inconnu : ${String(call.name)}`, true);
        };

        let conversation = addQuestion(
            repair(api),
            withContext(text || "Voici mes fichiers.", i18n.locale),
            attachments.flatMap(({blocks}) => blocks),
        );
        setApi(conversation);
        try {
            for (let turn = 0; turn < MAX_TURNS && !ctrl.signal.aborted; turn++) {
                const {content, stopReason} = await modelTurn({
                    messages: conversation,
                    signal: ctrl.signal,
                    onText: (chunk) => update((b) => ({...b, pieces: addText(b.pieces, chunk)})),
                    onThinking: (chunk) => update((b) => ({...b, thinking: b.thinking + chunk})),
                });
                conversation = [...conversation, {role: "assistant", content}];
                setApi(conversation);
                setStatus((s) => (s ? {...s, remaining: Math.max(0, s.remaining - 1)} : s));
                const calls = content.filter((b) => b.type === "tool_use");
                if (stopReason !== "tool_use" || !calls.length) {
                    break;
                }
                const results = await Promise.all(calls.map(execute));
                conversation = [...conversation, {role: "user", content: results}];
                setApi(conversation);
                update((b) => ({...b, pieces: breakText(b.pieces)}));
            }
        } catch (error) {
            if (ctrl.signal.aborted) {
                update((b) => ({...b, stopped: true}));
            } else {
                update((b) => ({...b, error: errorText(error)}));
            }
        } finally {
            conversation = repair(conversation);
            setApi(conversation);
            update((b) => ({...b, running: false}));
            setRunning(false);
            if (controller.current === ctrl) {
                controller.current = null;
            }
        }
    };

    const awaitingAnswer = awaiting.length > 0;

    return {status, statusFailed, refreshStatus, ready, canSend, running, awaitingAnswer, bubbles, send, canAttach, stop, reset, decide, respond};
};
