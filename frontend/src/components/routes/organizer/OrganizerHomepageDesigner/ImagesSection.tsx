import {useRef, useState} from "react";
import {t} from "@lingui/macro";
import {Dropzone, FileRejection, IMAGE_MIME_TYPE} from "@mantine/dropzone";
import {ActionIcon, Popover, Text} from "@mantine/core";
import {IconHelp} from "@tabler/icons-react";
import {DraftImage} from "./homepageDraft.ts";
import classes from "./OrganizerHomepageDesigner.module.scss";

const MAX_UPLOAD_SIZE = 30 * 1024 * 1024;

// The server's limit (CreateImageRequest::MAX_VIDEO_KILOBYTES), under Cloudflare's 100 MB.
const MAX_VIDEO_SIZE = 95 * 1024 * 1024;

const VIDEO_MIME_TYPES = ['video/mp4', 'video/quicktime', 'video/webm', 'video/x-m4v'];

// The minimum sizes checked by the server (ImageType::getMinimumDimensionsMap), checked here
// right away since the image is only uploaded when publishing.
const MIN_SIZE = {
    cover: {width: 600, height: 50},
    logo: {width: 100, height: 100},
};

const imageSize = (url: string) => new Promise<{ width: number, height: number }>((resolve, reject) => {
    const image = new window.Image();
    image.onload = () => resolve({width: image.naturalWidth, height: image.naturalHeight});
    image.onerror = reject;
    image.src = url;
});

// A video's first frame, as a picture: the preview's cover until the server makes its own.
const videoFirstFrame = (url: string) => new Promise<{ width: number, height: number, frameUrl: string }>((resolve, reject) => {
    const video = document.createElement('video');
    video.muted = true;
    video.playsInline = true;
    video.preload = 'auto';
    video.onerror = reject;
    video.onloadeddata = () => {
        video.currentTime = 0;
    };
    video.onseeked = () => {
        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d')?.drawImage(video, 0, 0);
        canvas.toBlob(blob => blob
            ? resolve({width: video.videoWidth, height: video.videoHeight, frameUrl: URL.createObjectURL(blob)})
            : reject(), 'image/jpeg', 0.85);
    };
    video.src = url;
});

export interface ImagePickerProps {
    kind: 'cover' | 'logo';
    label: string;
    recommendation: string;
    image: DraftImage;
    onChange: (image: DraftImage) => void;
    disabled?: boolean;
    // A cover may also be a video, converted by the server to a light web video.
    allowVideo?: boolean;
}

export const ImagePicker = ({kind, label, recommendation, image, onChange, disabled, allowVideo}: ImagePickerProps) => {
    const accept = allowVideo ? [...IMAGE_MIME_TYPE, ...VIDEO_MIME_TYPES] : IMAGE_MIME_TYPE;
    const tooLarge = allowVideo
        ? t`File is too large. Maximum size is 30MB for an image and 95MB for a video.`
        : t`File is too large. Maximum size is 30MB.`;

    const pickVideo = async (file: File) => {
        if (file.size > MAX_VIDEO_SIZE) {
            setError(tooLarge);
            return;
        }
        const videoUrl = URL.createObjectURL(file);
        try {
            const {width, height, frameUrl} = await videoFirstFrame(videoUrl);
            const {width: minWidth, height: minHeight} = MIN_SIZE[kind];
            if (width < minWidth || height < minHeight) {
                URL.revokeObjectURL(videoUrl);
                URL.revokeObjectURL(frameUrl);
                setError(t`This video is too small: at least ${minWidth} × ${minHeight} px.`);
                return;
            }
            setError(null);
            onChange({kind: 'new', file, url: frameUrl, videoUrl});
        } catch {
            URL.revokeObjectURL(videoUrl);
            setError(t`This video could not be read. Try an MP4 or MOV file.`);
        }
    };

    const inputRef = useRef<HTMLInputElement>(null);
    const [error, setError] = useState<string | null>(null);

    const pick = async (file?: File) => {
        if (!file) {
            return;
        }
        if (allowVideo && VIDEO_MIME_TYPES.includes(file.type)) {
            await pickVideo(file);
            return;
        }
        if (file.size > MAX_UPLOAD_SIZE) {
            setError(t`File is too large. Maximum size is 30MB.`);
            return;
        }
        const url = URL.createObjectURL(file);
        try {
            const {width, height} = await imageSize(url);
            const {width: minWidth, height: minHeight} = MIN_SIZE[kind];
            if (width < minWidth || height < minHeight) {
                URL.revokeObjectURL(url);
                setError(t`This image is too small: at least ${minWidth} × ${minHeight} px.`);
                return;
            }
        } catch {
            URL.revokeObjectURL(url);
            setError(t`Invalid file type. Please upload an image.`);
            return;
        }
        setError(null);
        onChange({kind: 'new', file, url});
    };

    const handleReject = (rejections: FileRejection[]) => {
        const code = rejections[0]?.errors[0]?.code;
        setError(code === 'file-too-large'
            ? tooLarge
            : allowVideo ? t`Invalid file type. Please upload an image or a video.` : t`Invalid file type. Please upload an image.`);
    };

    const actions = (
        <div className={classes.imageActions}>
            <button type="button" className={classes.textButton} disabled={disabled}
                    onClick={() => inputRef.current?.click()}>
                {t`Replace`}
            </button>
            <button type="button" className={`${classes.textButton} ${classes.removeButton}`}
                    disabled={disabled} onClick={() => {
                setError(null);
                onChange(null);
            }}>
                {t`Remove`}
            </button>
        </div>
    );

    const dropzone = (
        <Dropzone
            onDrop={([file]) => pick(file)}
            onReject={handleReject}
            accept={accept}
            maxSize={allowVideo ? MAX_VIDEO_SIZE : MAX_UPLOAD_SIZE}
            multiple={false}
            disabled={disabled}
            className={`${classes.dropzone} ${kind === 'logo' ? classes.logoDropzone : ''}`}
        >
            <div className={classes.dropzoneEmpty}>
                {allowVideo ? t`Add an image or a video` : t`Add an image`}
                <span className={classes.dropzoneHint}>
                    {allowVideo ? t`Image up to 30MB · Video up to 95MB` : t`Images only · Max 30MB`}
                </span>
            </div>
        </Dropzone>
    );

    return (
        <div className={classes.imageBlock}>
            <div className={classes.imageLabel}>
                <p className={classes.fieldLabel}>{label}</p>
                {/* A tap opens it on a phone, where a tooltip never shows: the tip in a little card. */}
                <Popover position="bottom-end" width={260} withArrow shadow="md">
                    <Popover.Target>
                        <ActionIcon variant="subtle" color="dark" radius="xl" aria-label={recommendation}>
                            <IconHelp size={18} stroke={2}/>
                        </ActionIcon>
                    </Popover.Target>
                    <Popover.Dropdown>
                        <Text size="sm">{recommendation}</Text>
                    </Popover.Dropdown>
                </Popover>
            </div>

            {!image && dropzone}
            {image && kind === 'cover' && (
                <>
                    {image.videoUrl
                        ? <video src={image.videoUrl} poster={image.url} className={classes.coverPreview} muted loop autoPlay playsInline/>
                        : <img src={image.url} alt="" className={classes.coverPreview}/>}
                    {actions}
                </>
            )}
            {image && kind === 'logo' && (
                <div className={classes.logoRow}>
                    <img src={image.url} alt="" className={classes.logoPreview}/>
                    {actions}
                </div>
            )}
            <input
                ref={inputRef}
                type="file"
                accept={accept.join(',')}
                hidden
                onChange={(event) => {
                    const file = event.target.files?.[0];
                    event.target.value = '';
                    pick(file);
                }}
            />

            {error && <p className={classes.imageError} role="alert">{error}</p>}
        </div>
    );
};

interface ImagesSectionProps {
    cover: DraftImage;
    logo: DraftImage;
    onChange: (key: 'cover' | 'logo', image: DraftImage) => void;
    disabled?: boolean;
}

export const ImagesSection = ({cover, logo, onChange, disabled}: ImagesSectionProps) => (
    <>
        <ImagePicker
            kind="cover"
            label={t`Cover Image`}
            recommendation={t`We recommend dimensions of 1950px by 650px, a ratio of 3:1, and a maximum file size of 30MB`}
            image={cover}
            onChange={(image) => onChange('cover', image)}
            disabled={disabled}
        />
        <ImagePicker
            kind="logo"
            label={t`Logo`}
            recommendation={t`We recommend dimensions of 400px by 400px, and a maximum file size of 30MB`}
            image={logo}
            onChange={(image) => onChange('logo', image)}
            disabled={disabled}
        />
    </>
);
