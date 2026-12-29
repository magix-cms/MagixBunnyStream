# MagixBunnyStream - Gestionnaire de Vidéos Bunny Stream pour Magix CMS 4

[![Release](https://img.shields.io/github/release/magix-cms/MagixBunnyStream.svg)](https://github.com/magix-cms/MagixBunnyStream/releases/latest) [![License](https://img.shields.io/github/license/magix-cms/MagixBunnyStream.svg)](LICENSE) [![PHP Version](https://img.shields.io/badge/php-%3E%3D%208.2-blue.svg)](https://php.net/) [![Magix CMS](https://img.shields.io/badge/Magix%20CMS-4.x-success.svg)](https://www.magix-cms.com/)

MagixBunnyStream est un gestionnaire de vidéos avancé de type **hybride** pour Magix CMS 4. Il permet d'uploader directement vos vidéos lourdes vers votre bibliothèque **Bunny Stream** via leur API REST (en streaming disque cURL à faible consommation RAM) et de les associer à n'importe quel module natif du cœur (Produits, Pages, Actualités, Catégories, Accueil, Catalogue, À propos).

Il intègre une gestion fine de la visibilité et une signature cryptographique **SHA-256 à expiration** (*Embed View Token Authentication*) permettant de vendre des contenus vidéo exclusifs (formations, tutoriels, replays) via `Magixcartpay` et `Magixaccount`.

<img width="1100" height="614" alt="MagixBunnyStream" src="https://github.com/user-attachments/assets/1342b43b-b421-4420-bf67-e5f3020425b7" />

## 🚀 Fonctionnalités principales

* **Upload Direct API Bunny Stream (Streaming Disque cURL)** : Téléversement depuis le back-office avec barre de progression en temps réel (`MagixForms.js`), création automatique de la vidéo distante, transfert binaire direct depuis le disque (sans saturer la RAM PHP), suppression automatique du fichier temporaire local et nettoyage automatique du GUID distant en cas d'erreur.
* **Édition sans ré-upload** : Modifiez le titre (synchronisé avec l'API Bunny Stream) et la visibilité (`Privée`, `Publique`, `Brouillon`) d'une vidéo déjà hébergée sans devoir la renvoyer.
* **Synchronisation des statuts & miniatures** : Bouton **Rafraîchir les statuts** dans l'administration pour suivre l'avancement de l'encodage (`Encodage...` / `Prête` / `Erreur`) et récupérer la miniature officielle depuis votre Pull Zone Bunny.
* **Protection Anti-Partage (URL Signées SHA-256)** : Les URL d'intégration (`<iframe>`) sont signées dynamiquement côté serveur avec une durée de validité configurable (`token_ttl_bs`, 2 heures par défaut). La clé de signature n'est jamais exposée côté client.
* **Visibilité Conditionnelle (Public / Privé / Brouillon)** : Diffusez des vidéos publiques en libre accès dans vos fiches produits ou pages, conservez des vidéos en brouillon, ou réservez vos vidéos privées à un tunnel de vente (`Magixcartpay`).
* **Aperçu sécurisé dans le back-office** : Modale de prévisualisation intégrée dans le tableau admin permettant de tester la lecture d'une vidéo privée sans avoir à acheter le produit.
* **Architecture Hybride & Multimodule** : Page de configuration dédiée avec bouton **Tester la connexion**, et widget AJAX injectable dans les onglets d'édition des modules du cœur (réorganisation par glisser-déposer et lecteur responsive Bootstrap 5.3).
* **Sécurité d'Upload Renforcée (`VideoUploadTool`)** : Validation stricte combinant liste blanche d'extensions, contrôle réel du type MIME via `finfo` et blocage des doubles extensions suspectes.

## 📦 Installation

1. Placez le dossier `MagixBunnyStream` dans le répertoire `plugins/`.
2. Installez le plugin depuis l'administration de Magix CMS 4.
3. Créez une **Video Library** dans votre compte [Bunny.net](https://bunny.net/) (l'encodage standard H.264 est gratuit et la facturation démarre à \$1/mois).
4. Rendez-vous dans **Plugins > MagixBunnyStream** pour renseigner vos identifiants API (voir le tableau ci-dessous) et cliquez sur **Tester la connexion** avant de sauvegarder.
5. *Note : Pour exploiter la fonctionnalité "Vidéos Privées" dans un espace membre ou un tunnel de vente, les plugins `Magixaccount` (comptes clients) et `Magixcartpay` (moteur e-commerce) doivent être installés et actifs.*

## 🔑 Configuration Bunny Stream

Dans le tableau de bord **Bunny.net > Stream > Votre Library** :

| Champ dans `MagixBunnyStream` | Emplacement dans Bunny.net | Exemple / Remarque |
| :--- | :--- | :--- |
| **Video Library ID** | **API > Video Library ID** | Numéro court (ex. `245891`) |
| **Stream API Key** | **API > API Key** | Clé lecture/écriture de la bibliothèque (différente de la clé globale du compte) |
| **CDN Hostname** | **API > CDN Hostname** | `vz-a1b2c3d4-e5f.b-cdn.net` (sans `https://` ; utilisé pour les miniatures admin) |
| **Token Authentication Key** | **Security > Embed View Token Authentication** | Active la signature SHA-256 expirante pour les vidéos privées |
| **Durée de validité du jeton** | Réglage interne du plugin | `7200` secondes (2 heures) par défaut |

### Réglages recommandés côté Bunny.net

* **Encoding** : Conservez l'encodage standard gratuit (H.264). Laissez *Premium encoding* et *Transcribing* désactivés.
* **Security > Allowed domains** : Ajoutez uniquement votre nom de domaine (ex. `mondomaine.be` et `www.mondomaine.be`).
* **Security > Block direct URL file access** : Activé pour bloquer l'accès direct aux flux vidéo hors du lecteur.
* **Security > Embed View Token Authentication** : Activé pour exiger la signature SHA-256 générée par le plugin.
* **Security > CDN Token Authentication** & **MediaCage Enterprise DRM** : Laissez désactivés.
* **Webhook URL** : Laissez **vide** (non requis ; la synchronisation des statuts s'effectue depuis le bouton **Rafraîchir les statuts** dans l'onglet du module).

## ⚙️ Configuration Serveur (Vidéos volumineuses)

Les vidéos étant réceptionnées temporairement par votre serveur avant leur transfert binaire vers Bunny Stream, assurez-vous que votre configuration PHP et serveur web (Apache/Nginx) autorise l'envoi de fichiers lourds (ex. jusqu'à 800 Mo) :

```ini
upload_max_filesize = 1024M
post_max_size = 1050M
memory_limit = 1024M
max_execution_time = 3600
max_input_time = 3600
```

*(Sous Nginx, pensez également à ajuster `client_max_body_size 1050m;` et `fastcgi_read_timeout 3600s;`).*

## 🎨 Intégration sur le site (Frontend)

L'affichage s'adapte automatiquement selon que la vidéo est publique (libre d'accès) ou privée (vendue avec un produit).

### 1. Vidéos Publiques (Layout Dynamique)

Vous n'avez **rien à coder**. Si vous ajoutez des vidéos « Publiques » à un produit, une page ou une actualité, le widget s'affichera automatiquement grâce au système de Layout Dynamique de Magix CMS via les hooks standards :

```smarty
{* S'insère automatiquement via le gestionnaire de Layout *}
{hook name="displayProductExtraContent" id_product=$product.id|default:0}
```

### 2. Vente de Vidéos (Zone Privée Sécurisée)

Pour les vidéos définies en « Privée » dans l'administration d'un produit, utilisez une zone conditionnelle dans votre thème (ex: `skin/votre_theme/catalog/product.tpl`) afin de débloquer le lecteur uniquement aux clients ayant acheté le produit :

```smarty
{* 1. MagixCartpay vérifie si le client connecté possède ce produit *}
{has_purchased id_product=$product.id|default:0 assign="user_owns_product"}

{if $user_owns_product}

    <div class="alert alert-success">
        <h5><i class="bi bi-unlock-fill"></i> Vos vidéos débloquées</h5>
        <p>Merci pour votre achat ! Voici vos accès vidéo :</p>
    </div>

    {* 2. Affiche UNIQUEMENT les vidéos MagixBunnyStream configurées en "Privée" *}
    {hook name="displayProductPrivateVideos" id_product=$product.id|default:0}

{else}

    <div class="card bg-light border-0 p-4 text-center">
        <i class="bi bi-lock fs-1 text-muted mb-3"></i>
        <h5>Contenu Vidéo Premium</h5>
        <p class="text-muted">Achetez ce produit pour débloquer l'accès complet aux vidéos.</p>

        {* 3. Affiche le bouton d'ajout au panier Magixcartpay *}
        {hook name="displayProductAddToCart" id_product=$product.id|default:0}
    </div>

{/if}
```

> **Note sur le cache :** Lorsque la clé *Token Authentication Key* est renseignée, le plugin conserve le cache SQL de la base de données (24 h) mais désactive le cache HTML Smarty sur ce widget afin de garantir que chaque visiteur reçoive une URL signée non expirée.

## 🛠️ Formats Vidéo pris en charge

Le système embarque un validateur strict (vérification combinée de l'extension et du `finfo` MIME-Type) empêchant l'upload de scripts malveillants :

* **Vidéos** : `.mp4`, `.avi`, `.mpeg`, `.mov`, `.qt` (`video/mp4`, `video/x-msvideo`, `video/mpeg`, `video/quicktime`)

## 📄 Licence

Ce projet est sous licence **GPLv3**. Voir le fichier [LICENSE](LICENSE) pour plus de détails. Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS)
