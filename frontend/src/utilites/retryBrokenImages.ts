// Pendant un déploiement, le proxy peut répondre 404 à une image pendant deux ou trois secondes, et
// Cloudflare fait garder cette erreur 4 heures au navigateur: recharger la page n'y change rien. On
// redemande alors l'image en sautant le cache, ce qui remplace la mauvaise copie.
const RETRY_DELAYS = [0, 3_000, 10_000];

const attempts = new WeakMap<HTMLImageElement, { src: string, count: number }>();

const retry = (image: HTMLImageElement) => {
    const src = image.src;
    if (!src || new URL(src, window.location.href).origin !== window.location.origin) {
        return;
    }

    const previous = attempts.get(image);
    const count = previous?.src === src ? previous.count : 0;
    if (count >= RETRY_DELAYS.length) {
        return;
    }
    attempts.set(image, {src, count: count + 1});

    window.setTimeout(async () => {
        await fetch(src, {cache: 'reload'}).catch(() => null);
        if (image.isConnected && image.src === src) {
            // Safari ne redemande pas une adresse en échec tant qu'elle n'a pas été retirée.
            image.removeAttribute('src');
            image.src = src;
        }
    }, RETRY_DELAYS[count]);
};

export const retryBrokenImages = () => {
    window.addEventListener('error', (event) => {
        if (event.target instanceof HTMLImageElement) {
            retry(event.target);
        }
    }, true);

    Array.from(document.images)
        .filter((image) => image.complete && image.naturalWidth === 0)
        .forEach(retry);
};
