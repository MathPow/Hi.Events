import {useEffect, useMemo, useState} from "react";
import {Dropzone, FileRejection, IMAGE_MIME_TYPE} from "@mantine/dropzone";
import {Loader, UnstyledButton} from "@mantine/core";
import {IconPhotoPlus, IconTrash} from "@tabler/icons-react";
import {t} from "@lingui/macro";
import {Product} from "../../../../types.ts";
import {useUploadImage} from "../../../../mutations/useUploadImage.ts";
import {useDeleteImage} from "../../../../mutations/useDeleteImage.ts";
import {queryClient} from "../../../../utilites/queryClient.ts";
import {GET_PRODUCTS_QUERY_KEY} from "../../../../queries/useGetProducts.ts";
import {GET_EVENT_PRODUCT_CATEGORIES_QUERY_KEY} from "../../../../queries/useGetProductCategories.ts";
import settings from "../../../routes/organizer/Settings/Settings.module.scss";
import classes from "./ProductImageField.module.scss";

const MAX_UPLOAD_SIZE = 30 * 1024 * 1024;

interface ProductImageFieldProps {
    product?: Product;
    pendingFile?: File | null;
    onPendingFileChange?: (file: File | null) => void;
}

const uploadErrors = (error: any): string => error?.response?.data?.errors?.image?.[0]
    || error?.response?.data?.message
    || t`Failed to upload image. Please try again.`;

/**
 * The product's photo. A saved product uploads it at once; a new one keeps the file until it is created.
 */
export const ProductImageField = ({product, pendingFile, onPendingFileChange}: ProductImageFieldProps) => {
    const uploadImage = useUploadImage();
    const deleteImage = useDeleteImage();
    const [saved, setSaved] = useState(product?.image ?? null);
    const [error, setError] = useState<string | null>(null);
    const isSavedProduct = !!product?.id;
    const busy = uploadImage.isPending || deleteImage.isPending;

    useEffect(() => setSaved(product?.image ?? null), [product?.image?.id]);

    const pendingUrl = useMemo(() => pendingFile ? URL.createObjectURL(pendingFile) : null, [pendingFile]);
    useEffect(() => () => {
        if (pendingUrl) {
            URL.revokeObjectURL(pendingUrl);
        }
    }, [pendingUrl]);

    const refresh = () => Promise.all([
        queryClient.invalidateQueries({queryKey: [GET_PRODUCTS_QUERY_KEY]}),
        queryClient.invalidateQueries({queryKey: [GET_EVENT_PRODUCT_CATEGORIES_QUERY_KEY]}),
    ]);

    const handleDrop = ([file]: File[]) => {
        if (!file) {
            return;
        }
        setError(null);
        if (!isSavedProduct) {
            onPendingFileChange?.(file);
            return;
        }
        uploadImage.mutate({image: file, imageType: 'PRODUCT_IMAGE', entityId: product.id}, {
            onSuccess: (response) => {
                setSaved(response.data);
                refresh();
            },
            onError: (uploadError) => setError(uploadErrors(uploadError)),
        });
    };

    const handleReject = (rejections: FileRejection[]) => {
        const code = rejections[0]?.errors[0]?.code;
        setError(code === 'file-too-large'
            ? t`File is too large. Maximum size is 30MB.`
            : t`Invalid file type. Please upload an image.`);
    };

    const remove = () => {
        setError(null);
        if (!isSavedProduct) {
            onPendingFileChange?.(null);
            return;
        }
        if (!saved) {
            return;
        }
        deleteImage.mutate({imageId: saved.id}, {
            onSuccess: () => {
                setSaved(null);
                refresh();
            },
        });
    };

    const previewUrl = isSavedProduct ? saved?.url : pendingUrl;

    return (
        <div className={classes.field}>
            <p className={settings.fieldLabel}>{t`Photo`}</p>
            <div className={classes.row}>
                <Dropzone
                    onDrop={handleDrop}
                    onReject={handleReject}
                    accept={IMAGE_MIME_TYPE}
                    maxSize={MAX_UPLOAD_SIZE}
                    multiple={false}
                    disabled={busy}
                    className={classes.dropzone}
                    data-filled={!!previewUrl || undefined}
                    aria-label={previewUrl ? t`Replace the photo` : t`Add a photo`}
                >
                    {busy && <Loader size="sm"/>}
                    {!busy && previewUrl && <img src={previewUrl} alt="" className={classes.preview}/>}
                    {!busy && !previewUrl && <IconPhotoPlus size={26} stroke={1.75}/>}
                </Dropzone>
                <div className={classes.text}>
                    <span>{previewUrl
                        ? t`Click the photo to replace it.`
                        : t`Shown next to the product on the event page. Square works best.`}</span>
                    {previewUrl && (
                        <UnstyledButton className={classes.remove} onClick={remove} disabled={busy}>
                            <IconTrash size={16} stroke={2}/>
                            {t`Remove the photo`}
                        </UnstyledButton>
                    )}
                </div>
            </div>
            {error && <p className={classes.error} role="alert">{error}</p>}
        </div>
    );
};
