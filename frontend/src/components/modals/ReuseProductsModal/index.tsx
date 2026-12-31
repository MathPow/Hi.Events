import {FormEvent, useState} from "react";
import {Button, Checkbox, NumberInput, TextInput, UnstyledButton} from "@mantine/core";
import {t} from "@lingui/macro";
import {IconArrowLeft, IconSearch, IconX} from "@tabler/icons-react";
import {Event, GenericModalProps, Product, ProductPriceType, ProductType, ReusableProduct} from "../../../types.ts";
import {useGetReusableProducts} from "../../../queries/useGetReusableProducts.ts";
import {useReuseProducts} from "../../../mutations/useReuseProducts.ts";
import {useHideReusableProduct} from "../../../mutations/useHideReusableProduct.ts";
import {DehorsPopup} from "../../common/DehorsPopup";
import {priceLabel} from "../../common/ProductsTable/ProductRow.tsx";
import {ListRowsSkeleton} from "../../common/Skeletons";
import {confirmationDialog} from "../../../utilites/confirmationDialog.tsx";
import {getCurrencySymbol} from "../../../utilites/currency.ts";
import {intlLocale} from "../../../utilites/intlLocale.ts";
import {showError, showSuccess} from "../../../utilites/notifications.tsx";
import classes from "./ReuseProductsModal.module.scss";
import {LIST_FADE_PX, useScrollFade} from "../../../hooks/useScrollFade.ts";

const ICONS = '/interface/admin/produits';
// Fewer products than that fit on the screen: nothing to search.
const SEARCH_FROM = 7;

interface ReuseProductsModalProps extends GenericModalProps {
    event: Event;
    currentProducts: Product[];
}

interface Draft {
    unlimited: boolean;
    // By price id; an empty field is ''.
    prices: Record<number, number | string>;
    quantities: Record<number, number | string>;
}

const normalize = (text: string) => text.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

const isSameProduct = (a: Product, b: Product) => a.product_type === b.product_type
    && a.title.trim().toLowerCase() === b.title.trim().toLowerCase();

const pricesOf = (product: Product) => (product.prices ?? []).map((price) => ({...price, id: price.id as number}));

const newDraft = ({product, event}: ReusableProduct, currency: string): Draft => ({
    unlimited: false,
    // An amount in another currency is not a price here.
    prices: Object.fromEntries(pricesOf(product).map(({id, price}) => [id, event.currency === currency ? price : ''])),
    quantities: Object.fromEntries(pricesOf(product).map(({id}) => [id, ''])),
});

const ProductIcon = ({product}: { product: Product }) => product.image?.url ? (
    <span className={classes.pastille} data-photo>
        <img src={product.image.url} alt="" loading="lazy"/>
    </span>
) : (
    <span className={classes.pastille} data-kind={product.product_type === ProductType.Ticket ? 'ticket' : 'product'}>
        <img src={`${ICONS}/${product.product_type === ProductType.Ticket ? 'billet' : 'sac'}.svg`} width={20} height={20} alt=""/>
    </span>
);

/**
 * « Reprendre un ancien produit »: the products of the organizer's other events, to add again without
 * typing them. First which ones, then the price and the quantity of this time.
 */
export const ReuseProductsModal = ({event, currentProducts, onClose}: ReuseProductsModalProps) => {
    const listRef = useScrollFade<HTMLUListElement>(true, LIST_FADE_PX);
    const {data: reusable, isError} = useGetReusableProducts(event.id);
    const reuseMutation = useReuseProducts();
    const hideMutation = useHideReusableProduct();
    const [search, setSearch] = useState('');
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [drafts, setDrafts] = useState<Record<number, Draft>>({});
    const [step, setStep] = useState<'choose' | 'adjust'>('choose');
    const [checked, setChecked] = useState(false);

    const items = reusable ?? [];
    const found = items.filter((item) => normalize(`${item.product.title} ${item.event.title}`).includes(normalize(search)));
    const selected = items.filter(({product}) => selectedIds.includes(product.id as number));

    const toggle = (item: ReusableProduct) => {
        const id = item.product.id as number;
        setSelectedIds((ids) => ids.includes(id) ? ids.filter((other) => other !== id) : [...ids, id]);
        setDrafts((all) => all[id] ? all : {...all, [id]: newDraft(item, event.currency)});
    };

    const change = (id: number, changes: (draft: Draft) => Partial<Draft>) =>
        setDrafts((all) => ({...all, [id]: {...all[id], ...changes(all[id])}}));

    const hide = ({product}: ReusableProduct) => confirmationDialog(
        t`Remove “${product.title}” from this list? It stays in its past events.`,
        () => hideMutation.mutate({eventId: event.id, productId: product.id}, {
            onSuccess: () => setSelectedIds((ids) => ids.filter((id) => id !== product.id)),
            onError: () => showError(t`Something went wrong. Please try again.`),
        }),
        {confirm: t`Remove`},
    );

    // The prices to type: one for all the sizes, none for a free ticket.
    const pricedRows = (product: Product) => {
        const prices = pricesOf(product);
        if (product.type === ProductPriceType.Free) {
            return [];
        }
        return product.type === ProductPriceType.Tiered ? prices : prices.slice(0, 1);
    };

    const missing = (value: number | string) => checked && value === '' ? t`Required` : undefined;

    const isComplete = selected.every(({product}) => {
        const draft = drafts[product.id as number];
        return pricedRows(product).every(({id}) => draft.prices[id] !== '')
            && (draft.unlimited || pricesOf(product).every(({id}) => draft.quantities[id] !== ''));
    });

    const submit = (submitEvent: FormEvent) => {
        submitEvent.preventDefault();
        setChecked(true);
        if (!isComplete) {
            return;
        }

        reuseMutation.mutate({
            eventId: event.id,
            products: selected.map(({product}) => {
                const draft = drafts[product.id as number];
                const shared = pricedRows(product)[0]?.id;

                return {
                    product_id: product.id as number,
                    prices: pricesOf(product).map(({id}) => ({
                        id,
                        price: shared === undefined
                            ? 0
                            : Number(draft.prices[product.type === ProductPriceType.Tiered ? id : shared]),
                        quantity: draft.unlimited ? null : Number(draft.quantities[id]),
                    })),
                };
            }),
        }, {
            onSuccess: () => {
                showSuccess(t`Added to your event`);
                onClose();
            },
            onError: (error: any) => showError(error?.response?.data?.errors?.products?.[0]
                ?? t`Something went wrong. Please try again.`),
        });
    };

    const quantityInput = (id: number, productId: number, label: string) => {
        const draft = drafts[productId];

        return (
            <NumberInput
                label={label}
                min={0}
                allowDecimal={false}
                allowNegative={false}
                disabled={draft.unlimited}
                placeholder={draft.unlimited ? t`Unlimited` : undefined}
                value={draft.unlimited ? '' : draft.quantities[id]}
                onChange={(value) => change(productId, ({quantities}) => ({quantities: {...quantities, [id]: value}}))}
                error={draft.unlimited ? undefined : missing(draft.quantities[id])}
            />
        );
    };

    const priceInput = (id: number, product: Product) => {
        const productId = product.id as number;

        return (
            <NumberInput
                label={product.type === ProductPriceType.Donation ? t`Minimum Price` : t`Price`}
                min={0}
                decimalScale={2}
                fixedDecimalScale
                allowNegative={false}
                leftSection={getCurrencySymbol(event.currency)}
                value={drafts[productId].prices[id]}
                onChange={(value) => change(productId, ({prices}) => ({prices: {...prices, [id]: value}}))}
                error={missing(drafts[productId].prices[id])}
            />
        );
    };

    const choose = (
        <>
            {items.length >= SEARCH_FROM && (
                <TextInput
                    value={search}
                    onChange={(changeEvent) => setSearch(changeEvent.currentTarget.value)}
                    leftSection={<IconSearch size={18}/>}
                    placeholder={t`Search a product or an event`}
                    aria-label={t`Search a product or an event`}
                />
            )}
            <ul ref={listRef} className={classes.list}>
                {found.map((item) => {
                    const {product, event: pastEvent} = item;
                    const id = product.id as number;
                    const labels = pricesOf(product).map((price) => price.label).filter(Boolean);
                    const date = new Intl.DateTimeFormat(intlLocale(), {
                        month: 'long', year: 'numeric', timeZone: pastEvent.timezone,
                    }).format(new Date(pastEvent.start_date));

                    return (
                        <li key={id} className={classes.row} data-selected={selectedIds.includes(id)}>
                            <label className={classes.choice}>
                                <Checkbox checked={selectedIds.includes(id)} onChange={() => toggle(item)}
                                          aria-label={product.title}/>
                                <ProductIcon product={product}/>
                                <span className={classes.text}>
                                    <span className={classes.title}>
                                        {product.title}
                                        {currentProducts.some((current) => isSameProduct(current, product)) && (
                                            <span className={classes.already}>{t`Already in this event`}</span>
                                        )}
                                    </span>
                                    <span className={classes.detail}>{pastEvent.title} · {date}</span>
                                    {labels.length > 1 && <span className={classes.detail}>{labels.join(' · ')}</span>}
                                </span>
                                <span className={classes.price}>{priceLabel(product, pastEvent.currency)}</span>
                            </label>
                            <UnstyledButton className={classes.hide} onClick={() => hide(item)}
                                            aria-label={t`Remove from this list`} title={t`Remove from this list`}>
                                <IconX size={18}/>
                            </UnstyledButton>
                        </li>
                    );
                })}
            </ul>
            {found.length === 0 && <p className={classes.empty}>{t`No product found.`}</p>}
            <div className={classes.actions} data-end>
                <Button disabled={selected.length === 0} onClick={() => setStep('adjust')}>{t`Continue`}</Button>
            </div>
        </>
    );

    const adjust = (
        <form onSubmit={submit} className={classes.form} noValidate>
            <div className={classes.cards}>
                {selected.map(({product, event: pastEvent}) => {
                    const id = product.id as number;
                    const prices = pricesOf(product);
                    const isTiered = product.type === ProductPriceType.Tiered;
                    const sold = prices.reduce((total, price) => total + (price.quantity_sold ?? 0), 0);

                    return (
                        <section key={id} className={classes.card} aria-label={product.title}>
                            <div className={classes.cardHead}>
                                <ProductIcon product={product}/>
                                <span className={classes.text}>
                                    <span className={classes.title}>{product.title}</span>
                                    <span className={classes.detail}>{t`${sold} sold last time`} · {pastEvent.title}</span>
                                </span>
                            </div>

                            {isTiered || prices.length === 1 ? prices.map((price) => (
                                <div key={price.id} className={classes.tier}>
                                    {isTiered && <span className={classes.tierLabel}>{price.label}</span>}
                                    <div className={classes.fields}>
                                        {product.type !== ProductPriceType.Free && priceInput(price.id, product)}
                                        {quantityInput(price.id, id, t`How many this time?`)}
                                    </div>
                                </div>
                            )) : (
                                <>
                                    <div className={classes.fields}>{priceInput(prices[0].id, product)}</div>
                                    <div className={classes.tier}>
                                        <span className={classes.tierLabel}>{t`How many this time?`}</span>
                                        <div className={classes.sizes}>
                                            {prices.map((price) => (
                                                <div key={price.id}>{quantityInput(price.id, id, price.label ?? '')}</div>
                                            ))}
                                        </div>
                                    </div>
                                </>
                            )}

                            <Checkbox label={t`No limit`} checked={drafts[id].unlimited}
                                      onChange={(changeEvent) => {
                                          const unlimited = changeEvent.currentTarget.checked;
                                          change(id, () => ({unlimited}));
                                      }}/>
                        </section>
                    );
                })}
            </div>
            <div className={classes.actions}>
                <Button type="button" variant="outline" leftSection={<IconArrowLeft size={18}/>}
                        onClick={() => setStep('choose')}>
                    {t`Back`}
                </Button>
                <Button type="submit" loading={reuseMutation.isPending}>{t`Add to the event`}</Button>
            </div>
        </form>
    );

    const body = () => {
        if (isError) {
            return <p className={classes.empty}>{t`Something went wrong. Please try again.`}</p>;
        }
        if (!reusable) {
            return <ListRowsSkeleton rows={4} trailing={['text']}/>;
        }
        if (items.length === 0) {
            return <p className={classes.empty}>{t`No past products yet. The ones from your other events will show up here.`}</p>;
        }
        return step === 'adjust' && selected.length > 0 ? adjust : choose;
    };

    return (
        <DehorsPopup
            onClose={onClose}
            title={t`Reuse a past product`}
            status={(
                <p className={classes.subtitle}>
                    {step === 'adjust'
                        ? t`Check the price and the quantity. Your past events do not change.`
                        : t`The tickets and products of your other events.`}
                </p>
            )}
        >
            <div className={classes.body}>{body()}</div>
        </DehorsPopup>
    );
};
