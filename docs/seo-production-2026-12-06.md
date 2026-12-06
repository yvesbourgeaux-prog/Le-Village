# SEO production — 6 décembre 2026

Les quatre fichiers de cette branche reprennent les sources Hostinger lues et sauvegardées le 6 décembre avant modification. Les correctifs ont été appliqués individuellement au site, après recette dans un dossier isolé sur le même hébergement. Aucun déploiement complet du dépôt ni génération des traductions n’a été lancé.

## Correctifs

- `.htaccess` : normalisation des alias publics connus vers leurs URL officielles ; GET/HEAD uniquement ; conservation des query strings UTM et `zc` ; protections `THE_REQUEST` contre les redirections des réécritures internes et de `DirectoryIndex`.
- `i18n-page.php` : conservation des packs supplémentaires de Noël et des cartes du 6 décembre présents sur le serveur ; horaires de l’accueil corrigés dans les 12 traductions avec les textes déjà présents sur la page restaurant ; données Restaurant cohérentes avec la fermeture du mardi et 21 h 15.
- `index.html` : même correction des horaires en français, sans changement des éléments graphiques ; carte du 6 décembre préservée depuis la version serveur.
- Page restaurant : description SEO en français précisant le déjeuner dès 24,50 € en semaine ; éléments graphiques, liens, images et scripts conservés.

## Vérifications

73 contrôles HTTP des règles sur Hostinger dans un dossier noindex ; rendu du véritable PHP et vérification des 13 accueils ; contrôles des canonical, hreflang, réservation et cartes de décembre. Les tests de regex couvrent également les passages internes de réécriture, qui ne doivent jamais déclencher une redirection externe.

## Ne pas déployer cette branche comme remplacement complet du serveur

Le site actuel possède 455 URL officielles, contre 429 dans le sitemap du dépôt de base. Des packs supplémentaires et sources Noël/6 décembre existent uniquement sur le serveur. Le catalogue `tools/i18n/catalogue.json` du dépôt est invalide en UTF-8 ; un ancien catalogue valide a été retrouvé au commit `fc9edf25155cf22f68f396a32d8381937ecb9ff3`, mais ne doit pas être restauré tel quel au détriment des traductions récentes. Le manifeste référence aussi un ancien fichier brunch absent.

Avant une prochaine génération ou un déploiement complet : récupérer l’ensemble des sources et packs supplémentaires du serveur, restaurer le catalogue en conservant toutes les traductions actuelles, réconcilier le manifeste et recetter les 455 URL. Le déploiement automatique Hostinger était désactivé lors de cette intervention ; il doit rester désactivé pendant cette réconciliation.

## Visibilité mesurée

Search Console, requête exacte « restaurant cagnes sur mer », du 7 novembre au 4 décembre 2026 : 1 398 impressions, 7 clics, CTR 0,5 %, position moyenne 9,9. La page restaurant concentre 1 395 impressions et les 7 clics. Ces valeurs agrègent les contextes d’affichage et ne garantissent pas la position lors d’une recherche manuelle locale.
