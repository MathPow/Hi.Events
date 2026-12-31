import {useState} from "react";
import {t} from "@lingui/macro";
import {Dropzone, FileRejection, IMAGE_MIME_TYPE} from "@mantine/dropzone";
import {IconX} from "@tabler/icons-react";
import {closestCenter, DndContext, DragEndEvent, KeyboardSensor, PointerSensor, TouchSensor, useSensor, useSensors} from "@dnd-kit/core";
import {arrayMove, rectSortingStrategy, SortableContext, sortableKeyboardCoordinates, useSortable} from "@dnd-kit/sortable";
import {CSS} from "@dnd-kit/utilities";
import {GalleryDraftImage} from "./eventPageDraft.ts";
import designer from "../../organizer/OrganizerHomepageDesigner/OrganizerHomepageDesigner.module.scss";
import classes from "./GalleryPicker.module.scss";

// The server's limits (CreateImageHandler::MAX_EVENT_GALLERY_IMAGES, ImageType::getMinimumDimensionsMap),
// checked here right away since the photos are only uploaded when publishing.
export const MAX_GALLERY_IMAGES = 20;
const MAX_UPLOAD_SIZE = 30 * 1024 * 1024;
const MIN_SIZE = 300;

const imageSize = (url: string) => new Promise<{ width: number, height: number }>((resolve, reject) => {
    const image = new window.Image();
    image.onload = () => resolve({width: image.naturalWidth, height: image.naturalHeight});
    image.onerror = reject;
    image.src = url;
});

// A photo of the gallery: dragged (or moved with the keyboard) to change its place.
const SortableTile = ({image, number, disabled, onRemove}: {
    image: GalleryDraftImage,
    number: number,
    disabled?: boolean,
    onRemove: () => void,
}) => {
    const {attributes, listeners, setNodeRef, transform, transition, isDragging} = useSortable({id: image.url, disabled});

    return (
        <div ref={setNodeRef}
             className={isDragging ? `${classes.tile} ${classes.dragging}` : classes.tile}
             style={{transform: CSS.Transform.toString(transform), transition}}
             {...attributes}
             {...listeners}
             aria-label={t`Photo ${number}: drag to change its place`}>
            <img src={image.url} alt="" className={classes.thumbnail} draggable={false}/>
            <button type="button" className={classes.remove} disabled={disabled}
                    aria-label={t`Remove photo ${number}`}
                    onPointerDown={(event) => event.stopPropagation()}
                    onKeyDown={(event) => event.stopPropagation()}
                    onClick={onRemove}>
                <IconX size={14} stroke={2.5}/>
            </button>
        </div>
    );
};

interface GalleryPickerProps {
    images: GalleryDraftImage[];
    onChange: (images: GalleryDraftImage[]) => void;
    disabled?: boolean;
}

export const GalleryPicker = ({images, onChange, disabled}: GalleryPickerProps) => {
    const [error, setError] = useState<string | null>(null);
    const room = MAX_GALLERY_IMAGES - images.length;

    const add = async (files: File[]) => {
        const added: GalleryDraftImage[] = [];
        let problem: string | null = null;

        for (const file of files) {
            if (added.length >= room) {
                problem = t`An event can have up to ${MAX_GALLERY_IMAGES} photos.`;
                break;
            }
            if (file.size > MAX_UPLOAD_SIZE) {
                problem = t`File is too large. Maximum size is 30MB.`;
                continue;
            }
            const url = URL.createObjectURL(file);
            try {
                const {width, height} = await imageSize(url);
                if (width < MIN_SIZE || height < MIN_SIZE) {
                    URL.revokeObjectURL(url);
                    const minWidth = MIN_SIZE, minHeight = MIN_SIZE;
                    problem = t`This image is too small: at least ${minWidth} × ${minHeight} px.`;
                    continue;
                }
            } catch {
                URL.revokeObjectURL(url);
                problem = t`Invalid file type. Please upload an image.`;
                continue;
            }
            added.push({kind: 'new', file, url});
        }

        setError(problem);
        if (added.length > 0) {
            onChange([...images, ...added]);
        }
    };

    const remove = (image: GalleryDraftImage) => {
        if (image.kind === 'new') {
            URL.revokeObjectURL(image.url);
        }
        setError(null);
        onChange(images.filter(other => other !== image));
    };

    // A small move starts a drag on a mouse; on a phone, a press of a moment, so the page still scrolls.
    const sensors = useSensors(
        useSensor(PointerSensor, {activationConstraint: {distance: 6}}),
        useSensor(TouchSensor, {activationConstraint: {delay: 200, tolerance: 8}}),
        useSensor(KeyboardSensor, {coordinateGetter: sortableKeyboardCoordinates}),
    );

    const move = ({active, over}: DragEndEvent) => {
        if (!over || active.id === over.id) {
            return;
        }
        const from = images.findIndex(image => image.url === active.id);
        const to = images.findIndex(image => image.url === over.id);
        if (from >= 0 && to >= 0) {
            onChange(arrayMove(images, from, to));
        }
    };

    const handleReject = (rejections: FileRejection[]) => {
        const code = rejections[0]?.errors[0]?.code;
        setError(code === 'file-too-large'
            ? t`File is too large. Maximum size is 30MB.`
            : t`Invalid file type. Please upload an image.`);
    };

    return (
        <div className={`${designer.imageBlock} ${classes.gallery}`}>
            <p className={designer.fieldLabel}>{t`Photos`}</p>
            <p className={designer.fieldHint}>
                {t`Up to ${MAX_GALLERY_IMAGES} photos. They follow the cover at the top of the page and appear under the description.`}
                {images.length > 1 && <> {t`Drag a photo to change its place.`}</>}
            </p>

            <div className={classes.grid}>
                <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={move}>
                    <SortableContext items={images.map(image => image.url)} strategy={rectSortingStrategy}>
                        {images.map((image, index) => (
                            <SortableTile key={image.url} image={image} number={index + 1} disabled={disabled}
                                          onRemove={() => remove(image)}/>
                        ))}
                    </SortableContext>
                </DndContext>

                {room > 0 && (
                    <Dropzone
                        onDrop={add}
                        onReject={handleReject}
                        accept={IMAGE_MIME_TYPE}
                        maxSize={MAX_UPLOAD_SIZE}
                        multiple
                        disabled={disabled}
                        className={`${designer.dropzone} ${classes.add}`}
                    >
                        <div className={classes.addContent}>
                            <span className={classes.plus} aria-hidden>+</span>
                            {t`Add photos`}
                        </div>
                    </Dropzone>
                )}
            </div>

            {error && <p className={designer.imageError} role="alert">{error}</p>}
        </div>
    );
};
