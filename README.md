# AI Context for Joomla

**English** · [Français](#français)

AI Context is a free Joomla system plugin that generates a Markdown context file describing your website, so that an AI assistant (Claude, ChatGPT, Gemini, Copilot…) gives answers that fit your website instead of a generic Joomla installation.

## Compatibility

| Package | Joomla | PHP |
|---|---|---|
| `plg_system_aicontext_j4-j6_x.y.z.zip` | 4.4, 5.x, 6.x | 7.2.5+ |
| `plg_system_aicontext_j3_x.y.z.zip` | 3.10 | 7.2+ |

Both packages produce the same file.

> The Joomla 4.4, 5 and 6 version has been tested on real websites. The Joomla 3.10 version has only been verified on a simulated database: feedback from Joomla 3 users is welcome in the [issues](https://github.com/web-eau-net/plg_system_aicontext/issues).

## What the file contains

Each section can be enabled or disabled in the plugin settings:

- **Website:** Joomla version, main global settings (SEF URLs, HTTPS, cache, compression, debug…), installed languages, multilingual status.
- **Server:** PHP and database versions, table prefix (optional), PHP limits and extensions.
- **Templates:** site and administrator templates, parent template, list of overrides (dated backup copies are counted, not listed).
- **Third-party extensions** with their version and status (core extensions can be hidden).
- **Custom fields:** ID, name, type, context.
- **Menus and database tables.**
- **Migration audit:** website size, template framework, components and modules actually used, third-party extensions with author and update server, table engines and collations. Enabled by default on Joomla 3.
- **Root files:** `robots.txt`, `.htaccess` (optional) and declared sitemaps. Long runs of similar lines (redirects, blocked IPs, user agents) are summarised.
- **Your working conventions:** free text added at the end of the file.

## Security

- Global settings are read through a **whitelist**: passwords, the secret key, database, mail and FTP credentials are never exported, and neither is user data.
- **Nothing is stored on the server:** the file is streamed directly to your browser.
- Download restricted to **Super Users**, with a session token check.
- The `.htaccess` content can be excluded.

Always review the file before sharing it.

## Installation and use

1. Download the package for your Joomla version from the [Releases](https://github.com/web-eau-net/plg_system_aicontext/releases) page.
2. Install it from **System > Install > Extensions**.
3. Enable **System - AI Context** in **System > Plugins**. If your website uses a persistent cache (Redis, Memcached…), clear it after enabling the plugin.
4. Choose the sections, add your conventions, save, then click **Download the context file**.
5. Attach the file to your conversation with your AI assistant, or paste its content (for example into an `AGENTS.md` or `CLAUDE.md` file for a development project).

Generate the file again after each update of Joomla or your extensions.

Updates are offered in **System > Update > Extensions**.

## Limitations

The plugin cannot know whether an extension exists for a newer Joomla version, and it does not detect changes made to core files or custom code inside templates.

## Changelog

- **1.1.1:** Joomla update server.
- **1.1.0:** migration audit section.
- **1.0.3:** summary of long runs of similar lines in `.htaccess` and `robots.txt`, override backups hidden.
- **1.0.2:** clean truncation of large files, redirect summary.
- **1.0.1:** warning when the plugin is disabled.
- **1.0.0:** first version.

## Licence

GNU General Public License version 2 or later, see [LICENSE](LICENSE).

© web-eau.net, [https://web-eau.net](https://web-eau.net)

---

## Français

AI Context est un plugin système Joomla gratuit qui génère un fichier de contexte au format Markdown décrivant votre site, pour qu'un assistant d'IA (Claude, ChatGPT, Gemini, Copilot…) donne des réponses adaptées à votre site plutôt qu'à une installation Joomla générique.

### Compatibilité

| Paquet | Joomla | PHP |
|---|---|---|
| `plg_system_aicontext_j4-j6_x.y.z.zip` | 4.4, 5.x, 6.x | 7.2.5+ |
| `plg_system_aicontext_j3_x.y.z.zip` | 3.10 | 7.2+ |

Les deux paquets produisent le même fichier.

> La version pour Joomla 4.4, 5 et 6 a été testée sur des sites réels. La version pour Joomla 3.10 n'a été vérifiée que sur une base de données simulée : les retours des utilisateurs de Joomla 3 sont les bienvenus dans les [issues](https://github.com/web-eau-net/plg_system_aicontext/issues).

### Contenu du fichier

Chaque section peut être activée ou désactivée dans les réglages du plugin :

- **Site :** version de Joomla, principaux réglages de la configuration (URL simplifiées, HTTPS, cache, compression, débogage…), langues installées, site multilingue ou non.
- **Serveur :** versions de PHP et de la base de données, préfixe des tables (facultatif), limites et extensions PHP.
- **Templates :** templates du site et de l'administration, template parent, liste des overrides (les copies de sauvegarde datées sont comptées, pas listées).
- **Extensions tierces** avec leur version et leur état (les extensions du cœur peuvent être masquées).
- **Champs personnalisés :** ID, nom, type, contexte.
- **Menus et tables de la base de données.**
- **Audit de migration :** taille du site, framework du template, composants et modules réellement utilisés, extensions tierces avec leur auteur et leur serveur de mise à jour, moteurs et interclassements des tables. Activé par défaut sous Joomla 3.
- **Fichiers racine :** `robots.txt`, `.htaccess` (facultatif) et sitemaps déclarés. Les longues suites de lignes similaires (redirections, IP bloquées, user agents) sont résumées.
- **Vos conventions de travail :** texte libre ajouté à la fin du fichier.

### Sécurité

- La configuration est lue via une **liste blanche** : les mots de passe, la clé secrète, les identifiants de la base de données, du serveur de mail et du FTP ne sont jamais exportés, pas plus que les données des utilisateurs.
- **Rien n'est stocké sur le serveur :** le fichier est envoyé directement à votre navigateur.
- Téléchargement réservé aux **Super Utilisateurs**, avec vérification du jeton de session.
- Le contenu du `.htaccess` peut être exclu.

Relisez toujours le fichier avant de le partager.

### Installation et utilisation

1. Téléchargez le paquet correspondant à votre version de Joomla sur la page [Releases](https://github.com/web-eau-net/plg_system_aicontext/releases).
2. Installez-le via **Système > Installer > Extensions**.
3. Activez **Système - AI Context** dans **Système > Plugins**. Si votre site utilise un cache persistant (Redis, Memcached…), videz-le après avoir activé le plugin.
4. Choisissez les sections, ajoutez vos conventions, enregistrez, puis cliquez sur **Télécharger le fichier de contexte**.
5. Joignez le fichier à votre conversation avec votre assistant d'IA, ou collez son contenu (par exemple dans un fichier `AGENTS.md` ou `CLAUDE.md` pour un projet de développement).

Générez à nouveau le fichier après chaque mise à jour de Joomla ou de vos extensions.

Les nouvelles versions sont proposées par le gestionnaire de mises à jour des extensions de Joomla.

### Limites

Le plugin ne peut pas savoir si une extension existe pour une version plus récente de Joomla, et il ne détecte pas les modifications apportées aux fichiers du cœur ni le code personnalisé dans les templates.

### Licence

GNU General Public License version 2 ou ultérieure, voir [LICENSE](LICENSE).

© web-eau.net, [https://web-eau.net](https://web-eau.net)
