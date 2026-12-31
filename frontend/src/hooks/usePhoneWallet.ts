import {useEffect, useState} from "react";

export type WalletPlatform = 'apple' | 'google';

// Le portefeuille du telephone: Apple Wallet sur iPhone, Google Wallet sur Android, rien ailleurs.
const phoneWallet = (): WalletPlatform | null => {
    const userAgent = window.navigator.userAgent;
    if (/iPhone|iPod/.test(userAgent)) {
        return 'apple';
    }
    if (/Android/i.test(userAgent)) {
        return 'google';
    }
    return null;
};

// Connu apres le premier rendu seulement: le serveur ne sait pas quel telephone lit la page.
export const usePhoneWallet = (): WalletPlatform | null => {
    const [wallet, setWallet] = useState<WalletPlatform | null>(null);

    useEffect(() => setWallet(phoneWallet()), []);

    return wallet;
};
