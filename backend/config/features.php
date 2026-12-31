<?php

return [
    // Toutes les fonctionnalites en essai, pour tous les comptes: vrai sur dev
    // (VITE_APP_ENVIRONMENT=dev), faux en prod ou chaque compte les recoit de l'admin.
    'all' => (bool)env('FEATURES_FOR_ALL_ACCOUNTS', env('VITE_APP_ENVIRONMENT') === 'dev'),
];
