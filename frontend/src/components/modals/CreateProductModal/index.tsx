import {Button} from "@mantine/core";
import {GenericModalProps, IdParam, Product, ProductPriceType, ProductType, TaxAndFee} from "../../../types.ts";
import {useForm} from "@mantine/form";
import {IconHistory} from "@tabler/icons-react";
import {useParams} from "react-router";
import {DehorsPopup} from "../../common/DehorsPopup";
import formClasses from "../../forms/ProductForm/ProductForm.module.scss";
import {ProductForm} from "../../forms/ProductForm";
import {useEffect, useState} from "react";
import {useGetTaxesAndFees} from "../../../queries/useGetTaxesAndFees.ts";
import {t} from "@lingui/macro";
import {useGetReusableProducts} from "../../../queries/useGetReusableProducts.ts";
import {useCreateProduct} from "../../../mutations/useCreateProduct.ts";
import {showError, showSuccess} from "../../../utilites/notifications.tsx";
import {useUploadImage} from "../../../mutations/useUploadImage.ts";
import {queryClient} from "../../../utilites/queryClient.ts";
import {GET_EVENT_PRODUCT_CATEGORIES_QUERY_KEY} from "../../../queries/useGetProductCategories.ts";
import {GET_PRODUCTS_QUERY_KEY} from "../../../queries/useGetProducts.ts";

interface CreateProductModalProps extends GenericModalProps {
    selectedCategoryId?: IdParam;
    // « Ajouter un billet » or « Ajouter un produit »: the type chosen before opening.
    productType?: ProductType;
    // Opens « Reprendre un ancien produit » instead of an empty form.
    onReuse?: () => void;
}

export const CreateProductModal = ({
                                       onClose,
                                       selectedCategoryId = undefined,
                                       productType = ProductType.Ticket,
                                       onReuse,
                                   }: CreateProductModalProps) => {
    const {eventId} = useParams();
    const {data: taxesAndFees, isFetched: taxesAndFeesLoaded} = useGetTaxesAndFees();
    const {data: reusable} = useGetReusableProducts(eventId);
    const createProductMutation = useCreateProduct();
    const uploadImage = useUploadImage();
    const [pendingImage, setPendingImage] = useState<File | null>(null);
    const form = useForm<Product>({
        initialValues: {
            title: '',
            description: '',
            max_per_order: 100,
            min_per_order: 1,
            sale_start_date: '',
            sale_end_date: '',
            start_collapsed: false,
            hide_before_sale_start_date: false,
            hide_after_sale_end_date: false,
            show_quantity_remaining: false,
            hide_when_sold_out: false,
            is_hidden_without_promo_code: false,
            is_highlighted: false,
            highlight_message: undefined,
            waitlist_enabled: null,
            option_heading: null,
            team_type: null,
            team_size: null,
            type: ProductPriceType.Paid,
            product_type: productType,
            tax_and_fee_ids: undefined,
            product_category_id: selectedCategoryId ? String(selectedCategoryId) : undefined,
            prices: [{
                price: 0,
                label: undefined,
                sale_end_date: undefined,
                sale_start_date: undefined,
                initial_quantity_available: undefined,
            }],
        },
    });

    const handleCreateProduct = (values: Product) => {
        createProductMutation.mutate({eventId, productData: values}, {
            onSuccess: async ({data: product}) => {
                if (pendingImage && product?.id && values.product_type === ProductType.General) {
                    try {
                        await uploadImage.mutateAsync({image: pendingImage, imageType: 'PRODUCT_IMAGE', entityId: product.id});
                        await Promise.all([
                            queryClient.invalidateQueries({queryKey: [GET_EVENT_PRODUCT_CATEGORIES_QUERY_KEY, eventId]}),
                            queryClient.invalidateQueries({queryKey: [GET_PRODUCTS_QUERY_KEY]}),
                        ]);
                    } catch {
                        showError(t`The product was created, but its photo could not be uploaded. Add it again from the product.`);
                    }
                }
                showSuccess(t`Successfully Created Product`);
                form.reset();
                onClose();
            },

            onError: (error: any) => {
                if (error?.response?.data?.errors) {
                    form.setErrors(error.response.data.errors);
                }
                showError(t`Unable to create product. Please check the your details`);
            }
        });
    }

    useEffect(() => {
        form.setFieldValue('tax_and_fee_ids', taxesAndFees
            ?.data
            ?.filter((item) => item.is_default)
            .map((item: TaxAndFee) => {
                return String(item.id);
            }) || []);
    }, [taxesAndFeesLoaded]);

    const isTicket = form.values.product_type === ProductType.Ticket;

    return (
        <DehorsPopup onClose={onClose} title={isTicket ? t`Add a ticket` : t`Add a product`}>
            <form onSubmit={form.onSubmit((values) => handleCreateProduct(values))} className={formClasses.form}>
                {onReuse && !!reusable?.length && (
                    <Button variant="outline" leftSection={<IconHistory size={20} stroke={1.75}/>}
                            className={formClasses.reuse} onClick={onReuse}>
                        {t`Reuse a past product`}
                    </Button>
                )}
                <ProductForm form={form} pendingImage={pendingImage} onPendingImageChange={setPendingImage}/>
                <div className={formClasses.actions} data-end>
                    <Button type="submit" loading={createProductMutation.isPending || uploadImage.isPending}>
                        {isTicket ? t`Add the ticket` : t`Add the product`}
                    </Button>
                </div>
            </form>
        </DehorsPopup>
    )
};
