import {useEffect, useRef, useState} from "react";
import {ExpressCheckoutElement, PaymentElement, useElements, useStripe} from "@stripe/react-stripe-js";
import {useParams} from "react-router";
import * as stripeJs from "@stripe/stripe-js";
import {Alert, Skeleton} from "@mantine/core";
import {t} from "@lingui/macro";
import classes from './StripeCheckoutForm.module.scss';
import {LoadingMask} from "../../common/LoadingMask";
import {useGetOrderPublic} from "../../../queries/useGetOrderPublic.ts";

// Les types de @stripe/stripe-js 1.x ne connaissent pas encore `paymentMethods`, que Stripe.js v3 accepte.
type ExpressCheckoutOptions = stripeJs.StripeExpressCheckoutElementOptions & {
    paymentMethods?: Record<string, 'auto' | 'always' | 'never'>;
};

/* eslint-disable lingui/no-unlocalized-strings */
// Apple Pay et Google Pay seulement, en un geste au-dessus du formulaire de carte.
// 'always': sans lui, Apple Pay ne s'affiche que dans Safari, et Google Pay jamais dans Firefox.
const expressCheckoutOptions: ExpressCheckoutOptions = {
    paymentMethods: {
        applePay: 'always',
        googlePay: 'always',
        link: 'never',
        paypal: 'never',
        amazonPay: 'never',
        klarna: 'never',
    },
    buttonType: {applePay: 'plain', googlePay: 'plain'},
    buttonTheme: {applePay: 'black', googlePay: 'black'},
    buttonHeight: 44,
    layout: {maxColumns: 2, maxRows: 0, overflow: 'never'},
};

// Les portefeuilles passent par les boutons express: le formulaire de carte ne les repete pas.
const paymentElementOptions: stripeJs.StripePaymentElementOptions = {
    layout: {
        type: "accordion",
        defaultCollapsed: false,
        radios: false,
        spacedAccordionItems: false,
    },
    wallets: {applePay: 'never', googlePay: 'never'},
};
/* eslint-enable lingui/no-unlocalized-strings */

export default function StripeCheckoutForm({setSubmitHandler}: {
    setSubmitHandler: (submitHandler: () => () => Promise<void>) => void
}) {
    const {eventId, orderShortId} = useParams();
    const stripe = useStripe();
    const elements = useElements();
    const [message, setMessage] = useState<string | undefined>('');
    // « Payer » reste inactif tant que le formulaire de carte n'est pas pret.
    const [isElementReady, setIsElementReady] = useState(false);
    // Les boutons Apple Pay / Google Pay n'apparaissent que si l'appareil en offre un.
    const [isExpressAvailable, setIsExpressAvailable] = useState(false);
    const messageRef = useRef<HTMLDivElement>(null);
    const {data: order, isFetched: isOrderFetched} = useGetOrderPublic(eventId, orderShortId, ['event']);

    // Carte ou portefeuille: la meme confirmation, le meme retour et les memes messages d'erreur.
    const confirmPayment = async () => {
        if (!stripe || !elements) {
            return;
        }

        // Le meme refus deux fois de suite doit etre annonce de nouveau.
        setMessage('');
        const {error} = await stripe.confirmPayment({
            elements,
            confirmParams: {
                return_url: window?.location.origin + `/checkout/${eventId}/${orderShortId}/payment_return`
            },
        });

        if (error?.type === "card_error" || error?.type === "validation_error") {
            setMessage(error.message);
        } else {
            setMessage(t`An unexpected error occurred.`);
        }
    };

    const handleExpressConfirm = async (event: stripeJs.StripeExpressCheckoutElementConfirmEvent) => {
        await confirmPayment();
        // Sans redirection, le paiement a echoue: la feuille Apple Pay / Google Pay se ferme sur un echec.
        event.paymentFailed({reason: 'fail'});
    };

    const handleExpressReady = (event: stripeJs.StripeExpressCheckoutElementReadyEvent) => {
        const available = event.availablePaymentMethods;
        setIsExpressAvailable(!!available && (available.applePay || available.googlePay));
    };

    useEffect(() => {
        if (!stripe) {
            return;
        }

        const clientSecret = new URLSearchParams(window?.location.search).get(
            "payment_intent_client_secret"
        );

        if (!clientSecret) {
            return;
        }

        stripe.retrievePaymentIntent(clientSecret).then(({paymentIntent}) => {
            switch (paymentIntent?.status) {
                case "succeeded":
                    setMessage(t`Payment succeeded!`);
                    break;
                case "processing":
                    setMessage(t`Your payment is processing.`);
                    break;
                case "requires_payment_method":
                    setMessage(t`Your payment was not successful, please try again.`);
                    break;
                default:
                    setMessage(t`Something went wrong.`);
                    break;
            }
        });
    }, [stripe]);

    useEffect(() => {
        if (setSubmitHandler && stripe && elements && isElementReady) {
            setSubmitHandler(() => confirmPayment);
        }
    }, [setSubmitHandler, stripe, elements, isElementReady]);

    // Sur telephone, « Payer » est en bas de l'ecran: le refus de la carte vient a l'acheteur.
    useEffect(() => {
        if (message) {
            messageRef.current?.scrollIntoView({behavior: 'smooth', block: 'center'});
        }
    }, [message]);

    // Une commande deja payee ou qui n'attend plus de paiement: la page Paiement l'annonce elle-meme.
    if (!isOrderFetched || !order?.payment_status) {
        return <Skeleton height={300} radius={22}/>;
    }

    return (
        <form id="payment-form">
            <>
                {(order?.payment_status === 'PAYMENT_FAILED' || window?.location.search.includes('payment_failed')) && (
                    <Alert mb={20} color={'red'}>{t`Your payment was unsuccessful. Please try again.`}</Alert>
                )}

                {message !== '' && <Alert ref={messageRef} mb={20} role={'alert'}>{message}</Alert>}
                <LoadingMask/>
                {/* Masque sans display:none: Stripe doit pouvoir rendre les boutons pour savoir s'ils sont offerts. */}
                <div className={isExpressAvailable ? classes.express : `${classes.express} ${classes.expressPending}`}>
                    <ExpressCheckoutElement
                        id="express-checkout-element"
                        options={expressCheckoutOptions}
                        onReady={handleExpressReady}
                        onConfirm={handleExpressConfirm}
                        onLoadError={() => setIsExpressAvailable(false)}
                    />
                    <div className={classes.divider}>
                        <span>{t`or pay by card`}</span>
                    </div>
                </div>
                <PaymentElement
                    className={classes.stripeForElement}
                    id="payment-element"
                    options={paymentElementOptions}
                    onReady={() => setIsElementReady(true)}
                    onLoadError={() => setMessage(t`The payment form couldn't load. Check your connection or turn off your ad blocker, then reload the page.`)}
                />
            </>
        </form>
    );
}
