import {t} from "@lingui/macro";
import type {ApiMessage, Block} from "./assistant.ts";

/**
 * What the person attaches in the assistant: photos, logos, PDFs, Word and text files, or a whole
 * brand kit in a ZIP. The model sees a reduced copy; the original file stays here, in the browser,
 * until the assistant puts it in place (placer_image, importer_document).
 */

export type AttachmentKind = "image" | "pdf" | "text";

export interface Attachment {
    // What the assistant calls it.
    id: string;
    name: string;
    kind: AttachmentKind;
    // Ready to upload: JPEG, PNG or WebP for an image.
    file: File;
    // A small data: URL, images only.
    preview?: string;
    blocks: Block[];
}

/** What a message of the person shows of its attachments. */
export type AttachmentSummary = Pick<Attachment, "id" | "name" | "kind" | "preview">;

export const MAX_ATTACHMENTS = 10;
export const ATTACHMENT_ACCEPT = "image/*,.svg,.heic,.pdf,.docx,.txt,.md,.csv,.zip";

const MB = 1024 * 1024;
const MAX_IMAGE_BYTES = 30 * MB;
// ImportOrganizerDocumentPdfAction::MAX_KILOBYTES
const MAX_PDF_BYTES = 10 * MB;
const MAX_ARCHIVE_BYTES = 100 * MB;
const MAX_ENTRY_BYTES = 30 * MB;
const MAX_TEXT_LENGTH = 60_000;
// Every turn sends the whole conversation again: under nginx's 35 MB and Anthropic's 32 MB.
const MAX_CONVERSATION_LENGTH = 20 * MB;
// ImageType and CreateImageRequest: at most 10000 px a side.
const MAX_IMAGE_SIDE = 10_000;
const MODEL_IMAGE_SIDE = 1568;
const MODEL_PNG_LENGTH = 1.5 * MB;
const VECTOR_SIDE = 1600;
const PREVIEW_SIDE = 160;

const TYPES: Record<string, string> = {
    jpg: "image/jpeg", jpeg: "image/jpeg", png: "image/png", webp: "image/webp", gif: "image/gif",
    svg: "image/svg+xml", heic: "image/heic", heif: "image/heif", avif: "image/avif",
    pdf: "application/pdf", txt: "text/plain", md: "text/markdown", csv: "text/csv",
    docx: "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
    zip: "application/zip",
};
const UPLOADABLE: Record<string, string> = {"image/jpeg": "jpg", "image/png": "png", "image/webp": "webp"};

/** A file that can't be attached, with the reason to show. */
class AttachmentError extends Error {
}

const extensionOf = (name: string) => name.split(".").pop()?.toLowerCase() ?? "";
const typeOf = (file: File) => TYPES[extensionOf(file.name)] ?? file.type;
const newAttachmentId = () => `piece-${Math.random().toString(36).slice(2, 7)}`;
// The name goes in the message to the model: on one line, without what closes the quotes.
const cleanName = (name: string) => (name.split("/").pop() ?? name).replace(/[\r\n«»[\]]+/g, " ").trim().slice(0, 100);

const base64Of = (blob: Blob) => new Promise<string>((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => resolve(String(reader.result).split(",")[1] ?? "");
    reader.onerror = () => reject(reader.error);
    reader.readAsDataURL(blob);
});

const loadImage = (url: string) => new Promise<HTMLImageElement>((resolve, reject) => {
    const image = new window.Image();
    image.onload = () => resolve(image);
    image.onerror = reject;
    image.src = url;
});

/** An SVG drawn large enough: many logos carry only a viewBox, or a tiny size. */
async function sizedSvg(file: File): Promise<Blob> {
    const svg = new DOMParser().parseFromString(await file.text(), "image/svg+xml").documentElement;
    const [, , boxWidth, boxHeight] = (svg.getAttribute("viewBox") ?? "").split(/[\s,]+/).map(Number);
    const width = boxWidth || parseFloat(svg.getAttribute("width") ?? "") || VECTOR_SIDE;
    const height = boxHeight || parseFloat(svg.getAttribute("height") ?? "") || VECTOR_SIDE;
    if (!svg.getAttribute("viewBox")) {
        svg.setAttribute("viewBox", `0 0 ${width} ${height}`);
    }
    const scale = VECTOR_SIDE / Math.max(width, height);
    svg.setAttribute("width", String(Math.round(width * scale)));
    svg.setAttribute("height", String(Math.round(height * scale)));
    return new Blob([new XMLSerializer().serializeToString(svg)], {type: "image/svg+xml"});
}

function draw(image: HTMLImageElement, maxSide: number, background?: string): HTMLCanvasElement {
    const scale = Math.min(1, maxSide / Math.max(image.naturalWidth, image.naturalHeight));
    const canvas = document.createElement("canvas");
    canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
    canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
    const context = canvas.getContext("2d")!;
    if (background) {
        context.fillStyle = background;
        context.fillRect(0, 0, canvas.width, canvas.height);
    }
    context.drawImage(image, 0, 0, canvas.width, canvas.height);
    return canvas;
}

const toBlob = (canvas: HTMLCanvasElement, type: string) => new Promise<Blob>((resolve, reject) =>
    canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error("canvas"))), type, 0.88));

/**
 * The main colors (RGBA pixels), most present first: the model guesses a hex code from a picture
 * only roughly, a brand needs the exact one.
 */
export function mainColors(pixels: ArrayLike<number>): { colors: string[]; transparent: boolean } {
    const buckets = new Map<number, { count: number; r: number; g: number; b: number }>();
    let clear = 0;
    for (let i = 0; i < pixels.length; i += 4) {
        if (pixels[i + 3] < 200) {
            clear += 1;
            continue;
        }
        const [r, g, b] = [pixels[i], pixels[i + 1], pixels[i + 2]];
        const key = ((r >> 4) << 8) | ((g >> 4) << 4) | (b >> 4);
        const bucket = buckets.get(key) ?? {count: 0, r: 0, g: 0, b: 0};
        bucket.count += 1;
        bucket.r += r;
        bucket.g += g;
        bucket.b += b;
        buckets.set(key, bucket);
    }

    const kept: number[][] = [];
    for (const {count, r, g, b} of [...buckets.values()].sort((x, y) => y.count - x.count)) {
        const color = [r, g, b].map((sum) => Math.round(sum / count));
        const distinct = kept.every((other) => Math.hypot(...other.map((value, i) => value - color[i])) > 48);
        if (distinct) {
            kept.push(color);
        }
        if (kept.length === 6) {
            break;
        }
    }

    return {
        colors: kept.map((color) => `#${color.map((value) => value.toString(16).padStart(2, "0")).join("")}`),
        transparent: clear > pixels.length / 4 / 50,
    };
}

async function imageAttachment(file: File): Promise<Attachment> {
    const name = cleanName(file.name);
    if (file.size > MAX_IMAGE_BYTES) {
        throw new AttachmentError(t`${name}: this image is too large (30 MB at most).`);
    }
    const type = typeOf(file);
    let url = "";
    try {
        url = URL.createObjectURL(type === "image/svg+xml" ? await sizedSvg(file) : file);
        const image = await loadImage(url);
        const sample = draw(image, 96);
        const {colors, transparent} = mainColors(
            sample.getContext("2d")!.getImageData(0, 0, sample.width, sample.height).data,
        );

        const id = newAttachmentId();
        const largest = Math.max(image.naturalWidth, image.naturalHeight);
        const upload = UPLOADABLE[type] && largest <= MAX_IMAGE_SIDE
            ? new File([file], `${id}.${UPLOADABLE[type]}`, {type})
            : await toBlob(draw(image, 4000), type === "image/heic" || type === "image/heif" ? "image/jpeg" : "image/png")
                .then((blob) => new File([blob], `${id}.${UPLOADABLE[blob.type]}`, {type: blob.type}));

        let seen: Blob | null = type === "image/jpeg" ? null : await toBlob(draw(image, MODEL_IMAGE_SIDE), "image/png");
        if (!seen || seen.size > MODEL_PNG_LENGTH) {
            seen = await toBlob(draw(image, MODEL_IMAGE_SIDE, "#ffffff"), "image/jpeg");
        }

        const details = [
            `image de ${image.naturalWidth} × ${image.naturalHeight} px`,
            ...(transparent ? ["fond transparent"] : []),
            ...(colors.length ? [`couleurs dominantes : ${colors.join(", ")}`] : []),
        ].join(", ");

        return {
            id, name, kind: "image", file: upload,
            preview: draw(image, PREVIEW_SIDE).toDataURL("image/png"),
            blocks: [
                {type: "text", text: `[Pièce jointe ${id} : « ${name} », ${details}]`},
                {type: "image", source: {type: "base64", media_type: seen.type, data: await base64Of(seen)}},
            ],
        };
    } catch {
        throw new AttachmentError(t`${name}: this image can't be read here. Export it as JPEG or PNG.`);
    } finally {
        URL.revokeObjectURL(url);
    }
}

async function pdfAttachment(file: File): Promise<Attachment> {
    const name = cleanName(file.name);
    if (file.size > MAX_PDF_BYTES) {
        throw new AttachmentError(t`${name}: this PDF is too large (10 MB at most).`);
    }
    const id = newAttachmentId();
    return {
        id, name, kind: "pdf",
        file: new File([file], `${name.replace(/\.pdf$/i, "")}.pdf`, {type: "application/pdf"}),
        blocks: [
            {type: "text", text: `[Pièce jointe ${id} : « ${name} », PDF]`},
            {type: "document", source: {type: "base64", media_type: "application/pdf", data: await base64Of(file)}},
        ],
    };
}

function textAttachment(file: File, content: string): Attachment {
    const name = cleanName(file.name);
    const text = content.trim();
    if (!text) {
        throw new AttachmentError(t`${name}: this file has no text to read.`);
    }
    if (text.length > MAX_TEXT_LENGTH) {
        throw new AttachmentError(t`${name}: this text is too long. Keep only the useful part.`);
    }
    const id = newAttachmentId();
    return {
        id, name, kind: "text", file,
        blocks: [
            {type: "text", text: `[Pièce jointe ${id} : « ${name} », texte]`},
            {type: "document", source: {type: "text", media_type: "text/plain", data: text}},
        ],
    };
}

/** The entries of a ZIP that `keep` wants. fflate only loads when there is one to open. */
async function unzip(file: File, keep: (name: string) => boolean): Promise<Record<string, Uint8Array>> {
    const {unzip: open} = await import("fflate");
    const bytes = new Uint8Array(await file.arrayBuffer());
    return new Promise((resolve, reject) => open(
        bytes,
        {filter: (entry) => entry.originalSize <= MAX_ENTRY_BYTES && keep(entry.name)},
        (error, entries) => (error ? reject(error) : resolve(entries)),
    ));
}

/** The text of a Word file, one line per paragraph. */
export function wordText(xml: string): string {
    const body = new DOMParser().parseFromString(xml, "application/xml");
    return [...body.getElementsByTagName("w:p")]
        .map((paragraph) => [...paragraph.getElementsByTagName("*")]
            .map((node) => (node.nodeName === "w:t" ? node.textContent : node.nodeName === "w:tab" ? "\t" : node.nodeName === "w:br" ? "\n" : ""))
            .join(""))
        .join("\n");
}

async function wordAttachment(file: File): Promise<Attachment> {
    const name = cleanName(file.name);
    let xml: Uint8Array | undefined;
    try {
        xml = (await unzip(file, (entry) => entry === "word/document.xml"))["word/document.xml"];
    } catch {
        // Not a Word file: same message as one without its text.
    }
    if (!xml) {
        throw new AttachmentError(t`${name}: this file can't be opened.`);
    }
    return textAttachment(file, wordText(new TextDecoder().decode(xml)));
}

/** The files of a brand kit that can be read, without the system's hidden ones. */
async function filesOfArchive(archive: File): Promise<File[]> {
    const name = cleanName(archive.name);
    if (archive.size > MAX_ARCHIVE_BYTES) {
        throw new AttachmentError(t`${name}: this ZIP is too large (100 MB at most).`);
    }
    const readable = (path: string) => {
        const extension = extensionOf(path);
        return extension !== "zip" && extension in TYPES
            && !path.startsWith("__MACOSX/") && !(path.split("/").pop() ?? "").startsWith(".");
    };
    let entries: Record<string, Uint8Array>;
    try {
        // Enough to fill a message: the rest of a large kit is not even unpacked.
        let taken = 0;
        entries = await unzip(archive, (path) => readable(path) && ++taken <= MAX_ATTACHMENTS + 1);
    } catch {
        throw new AttachmentError(t`${name}: this file can't be opened.`);
    }
    const files = Object.entries(entries).map(([path, bytes]) =>
        new File([bytes as BlobPart], path.split("/").pop() ?? path, {type: TYPES[extensionOf(path)]}));
    if (!files.length) {
        throw new AttachmentError(t`${name}: nothing to use in this ZIP (images, PDF, Word or text).`);
    }
    return files;
}

async function attachmentOf(file: File): Promise<Attachment> {
    const type = typeOf(file);
    if (type.startsWith("image/")) {
        return imageAttachment(file);
    }
    if (type === TYPES.pdf) {
        return pdfAttachment(file);
    }
    if (type === TYPES.docx) {
        return wordAttachment(file);
    }
    if (type.startsWith("text/")) {
        return textAttachment(file, await file.text());
    }
    const name = cleanName(file.name);
    throw new AttachmentError(t`${name}: this type of file isn't supported. Send images, PDF, Word, text or a ZIP.`);
}

/** Reads the chosen files, up to `room` of them; what can't be attached comes back as reasons. */
export async function readAttachments(files: File[], room: number): Promise<{ attachments: Attachment[]; problems: string[] }> {
    const attachments: Attachment[] = [];
    const problems: string[] = [];
    const attempt = async <T, >(work: () => Promise<T>): Promise<T | undefined> => {
        try {
            return await work();
        } catch (error) {
            problems.push(error instanceof AttachmentError ? error.message : t`This file can't be opened.`);
        }
    };

    const queue: File[] = [];
    for (const file of files) {
        queue.push(...(typeOf(file) === TYPES.zip || file.type === "application/x-zip-compressed"
            ? await attempt(() => filesOfArchive(file)) ?? []
            : [file]));
    }
    for (const file of queue) {
        if (attachments.length >= room) {
            problems.push(t`Up to ${MAX_ATTACHMENTS} files per message: the others were left out.`);
            break;
        }
        const attachment = await attempt(() => attachmentOf(file));
        if (attachment) {
            attachments.push(attachment);
        }
    }
    return {attachments, problems};
}

const isFileBlock = (block: Block) => block.type === "image" || block.type === "document";

const lengthOf = (blocks: Block[]): number => blocks.reduce((sum, block) => sum
    + (isFileBlock(block) ? String((block.source as { data?: string })?.data ?? "").length : 0)
    + (Array.isArray(block.content) ? lengthOf(block.content as Block[]) : 0), 0);

const conversationBlocks = (api: ApiMessage[]) => api.flatMap(({content}) => (typeof content === "string" ? [] : content));

/** Whether these files still fit in a conversation sent whole at every turn. */
export const fitsConversation = (api: ApiMessage[], attachments: Attachment[]) =>
    lengthOf(conversationBlocks(api)) + lengthOf(attachments.flatMap(({blocks}) => blocks)) <= MAX_CONVERSATION_LENGTH;

const LOST_FILE: Block = {
    type: "text",
    text: "[Le contenu de cette pièce jointe n'est plus disponible depuis le rechargement de la page : redemande-la si tu en as besoin.]",
};

/**
 * The conversation as kept for a reload: without its files, too big for the tab's storage. The
 * model's signed thinking only holds in the conversation that produced it, so it goes with them.
 */
export function withoutFiles(api: ApiMessage[]): ApiMessage[] {
    const hasFiles = (blocks: Block[]): boolean => blocks.some((block) =>
        isFileBlock(block) || (Array.isArray(block.content) && hasFiles(block.content as Block[])));
    if (!hasFiles(conversationBlocks(api))) {
        return api;
    }
    const strip = (blocks: Block[]): Block[] => blocks
        .filter((block) => block.type !== "thinking" && block.type !== "redacted_thinking")
        .map((block) => isFileBlock(block)
            ? LOST_FILE
            : Array.isArray(block.content) ? {...block, content: strip(block.content as Block[])} : block);
    return api.map((message) => (typeof message.content === "string" ? message : {...message, content: strip(message.content)}));
}
