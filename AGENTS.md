# AGENTS.md

Règles pour les agents de code travaillant sur `bryxfr/extensions`.

**Lire ce fichier avant de commencer** toute tâche (Cursor, Claude Code ou autre).

## Projet

- Extensions phpBB 3.3 publiques de Bryx (phpBBHost.com), publiées sur GitHub et proposées sur phpBB.com (Customisation Database). Dépôt public : tout ce qui est poussé est visible de tous.
- Un dossier par extension à la racine (`<nom>/`), installé sur un forum dans `ext/bryxfr/<nom>/`. Présentation générale dans `README.md`, une présentation par extension dans `<nom>/README.md`.
- Licence GPL-2.0 (`LICENSE` à la racine), obligatoire sur phpBB.com.
- Ces extensions sont des copies détachées de la plateforme phpBBHost (code privé). Elles ne dépendent de rien d'autre que de phpBB : jamais de code, de classe, de constante, de table ni de réglage de la plateforme.

## Règles de code

- Normes de codage de phpBB : tabulations, LF, accolades sur leur propre ligne.
- Aucun fichier du cœur de phpBB modifié : uniquement les événements et services natifs.
- Espace de noms `bryxfr\<nom>`, services `bryxfr.<nom>.*`, tables `$table_prefix . 'bryxfr_<nom>…'`, réglages `bryxfr_<nom>_*`, permissions `u_bryxfr_*` / `a_bryxfr_*`.
- `composer.json` : `"name": "bryxfr/<nom>"`, `"license": "GPL-2.0-only"`, auteur Bryx, `extra.display-name` au format « phpBBHost.com - Nom », `soft-require` phpBB 3.3. `ext.php` refuse l'activation sous PHP 8.1 (`is_enableable`).
- En-tête GPL dans chaque fichier PHP, commentaires courts en anglais.
- Langues : anglais (obligatoire) et français pour chaque texte.
- Toute évolution de la base passe par une migration de l'extension (`<nom>/migrations/`), jamais renumérotée ; la désactivation puis l'effacement des données doivent tout retirer.
- Nouveau réglage : désactivé par défaut, sauf si l'extension n'a pas de sens sans lui.
- Bloc de soutien : `event/support.php`, `adm/style/event/acp_ext_details_end.html` et `language/*/support.php`, identiques dans chaque extension (seul le nom change). Liens : don Stripe, forum phpBBHost.com, support `https://www.phpbbhost.com/forum/f9-support`.
- Aucune référence à un autre service ou hébergeur de forums (code, commentaires, langues, docs).
- Code tiers : garder sa licence et sa mention en tête de fichier et dans le README (ex. Tribute.js, MIT, dans `mentions`).
- Après un changement visible : augmenter `version` dans `composer.json` et mettre à jour le README de l'extension.
- Ne jamais committer de mot de passe, clé, jeton ou fichier de configuration.

## Vérifications

- `php -l` sur chaque fichier PHP modifié.
- Installation sur un phpBB 3.3 vierge (dernière version) : activer, désactiver, effacer les données, réactiver, sans erreur.
- Test réel de la fonction dans les pages concernées (forum et ACP), en anglais et en français.
- `seourls` : tester avec le `.htaccess` d'origine de phpBB (règles ajoutées à l'activation, retirées à la désactivation) et sans règles (liens classiques, aucune page d'erreur).
- Ne jamais prétendre avoir testé ce qui n'a pas été exécuté ; signaler la version de PHP utilisée.

## Git

- Push direct sur `master` après les vérifications, avec l'accord de Bryx.
- Jamais de push forcé ni de réinitialisation sans accord de Bryx.
- Après le push, donner le lien du commit.

## Conduite

- Faire ce qui est demandé, sans refonte ni ajout non demandé. Question courte si la décision est risquée ou ambiguë, plan court pour un gros chantier.
- Rapport final court, en français : ce qui a changé, ce qui a été vérifié.

## Sobriété

- Ne lire que les fichiers utiles à la tâche.
- Ne pas relire un fichier déjà lu.
- Compte rendu final court.

## Tokens

- Réponses : 5 lignes max. Pas de préambule.
- Recherche : `grep` avec chemin précis + motif exact. Jamais large.
- Lecture : range de lignes uniquement.
- Modifications : diffs uniquement.
- Stop dès que c'est fait.
