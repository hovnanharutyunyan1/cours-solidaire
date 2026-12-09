# La course solidaire

Application web de gestion d'une **course solidaire** au lycée : les élèves courent, leurs proches les parrainent (montant fixe ou par tour couru) et l'argent collecté est reversé à une association. Toutes les données sont rattachées à une **édition**, ce qui permet de réutiliser l'application d'une année sur l'autre.

Projet d'AP SLAM, BTS SIO 2e année, réalisé en Scrum sur 7 sprints.

> L'application traite des **données de mineurs**, dont des données de santé. On n'utilise **jamais de vraies données** d'élèves, ni en local, ni en pré-production : uniquement les fixtures.

---

## Sommaire

1. [Stack technique](#1-stack-technique)
2. [Prérequis : installer les outils](#2-prérequis--installer-les-outils)
3. [Installer le projet](#3-installer-le-projet)
4. [Se connecter à la base avec DBeaver](#4-se-connecter-à-la-base-avec-dbeaver)
5. [Travailler au quotidien](#5-travailler-au-quotidien)
6. [Comptes de test](#6-comptes-de-test)
7. [Conventions Git](#7-conventions-git)
8. [Conventions de code et de base de données](#8-conventions-de-code-et-de-base-de-données)
9. [Migrations et fixtures](#9-migrations-et-fixtures)
10. [Dépannage](#10-dépannage)

---

## 1. Stack technique

| Élément | Version |
|---|---|
| PHP | 8.5 |
| Symfony | 8.1 (montée en 8.2 prévue : fin de maintenance de 8.1 en janvier 2027) |
| Base de données | PostgreSQL 19, dans un conteneur Docker |
| ORM | Doctrine ORM + Doctrine Migrations |
| Front | Twig, Symfony UX (Turbo, Stimulus), AssetMapper (pas de Node) |
| Tests | PHPUnit, WebTestCase |

Ports utilisés en local :

| Service | Adresse |
|---|---|
| Application (`symfony serve`) | http://127.0.0.1:8000 |
| PostgreSQL (conteneur) | `127.0.0.1:5433` |

> Le port de la base est **5433** (et non 5432, le port habituel de PostgreSQL) pour ne pas entrer en conflit avec un PostgreSQL déjà installé ou un autre conteneur sur votre poste.

---

## 2. Prérequis : installer les outils

Les commandes ci-dessous sont pour **Ubuntu 24.04** (postes du lycée). Sous Windows, voir [Windows](#windows) en fin de section.

À faire **une seule fois** par poste. Si un outil est déjà installé, vérifiez juste sa version.

### 2.1 PHP 8.5 et ses extensions

PHP 8.5 n'est pas dans les dépôts officiels d'Ubuntu 24.04 : on utilise le dépôt `ondrej/php`.

```bash
sudo add-apt-repository ppa:ondrej/php   # inutile si le dépôt est déjà présent
sudo apt update
sudo apt install -y php8.5-cli php8.5-pgsql php8.5-intl php8.5-mbstring php8.5-xml php8.5-zip php8.5-curl
```

> Pas de paquet `php8.5-opcache` : depuis PHP 8.5, OPcache est intégré à PHP.

Si plusieurs versions de PHP sont installées, faire de 8.5 la version par défaut :

```bash
sudo update-alternatives --set php /usr/bin/php8.5
```

Régler le fuseau horaire (sinon PHP est en UTC, et les heures de passage du jour J seraient fausses) :

```bash
echo "date.timezone = Europe/Paris" | sudo tee /etc/php/8.5/cli/conf.d/99-timezone.ini
```

Vérification :

```bash
php -v                                              # PHP 8.5.x
php -r 'echo date_default_timezone_get(), "\n";'    # Europe/Paris
php -m | grep -E 'pdo_pgsql|intl|mbstring|zip'      # les 4 doivent apparaître
```

### 2.2 Composer (version officielle)

**Ne pas utiliser le paquet Ubuntu `composer`** : il est trop ancien (2.7, incompatible avec PHP 8.5) et ne peut pas se mettre à jour. S'il est installé, le supprimer d'abord :

```bash
sudo apt remove -y composer
```

Puis installer la version officielle (procédure de https://getcomposer.org/download/, avec vérification de la signature) :

```bash
cd /tmp
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
EXPECTED=$(php -r "echo trim(file_get_contents('https://composer.github.io/installer.sig'));")
ACTUAL=$(php -r "echo hash_file('sha384', 'composer-setup.php');")
[ "$EXPECTED" = "$ACTUAL" ] && echo "Signature OK" || echo "SIGNATURE INVALIDE, ne pas continuer"
php composer-setup.php --quiet && rm composer-setup.php
sudo mv composer.phar /usr/local/bin/composer
hash -r
composer --version     # Composer version 2.11 ou plus
```

Pour les mises à jour suivantes : `composer self-update`. **Ne jamais lancer Composer avec `sudo`** (sauf pour `self-update`).

### 2.3 Symfony CLI

```bash
curl -1sLf 'https://dl.cloudsmith.io/public/symfony/stable/setup.deb.sh' | sudo -E bash
sudo apt install -y symfony-cli
symfony version
```

Le projet contient un fichier `.php-version` : le Symfony CLI utilise automatiquement PHP 8.5 dans ce dossier, même si une autre version est installée.

> Si chaque commande `symfony` affiche un avertissement « The configuration location for the Symfony CLI has changed », déplacer l'ancien dossier de configuration :
> ```bash
> symfony server:stop --all; symfony proxy:stop; mv ~/.symfony5 ~/.config/symfony-cli
> ```

### 2.4 Docker

Si Docker n'est pas installé, suivre https://docs.docker.com/engine/install/ubuntu/ (le plugin `docker compose` est inclus).

**Pour utiliser Docker sans `sudo`**, ajouter votre utilisateur au groupe `docker` :

```bash
sudo groupadd docker 2>/dev/null; sudo usermod -aG docker $USER
```

> Si Docker est installé en **snap** (`snap list | grep docker`), utiliser à la place :
> ```bash
> sudo addgroup --system docker; sudo adduser $USER docker
> sudo snap disable docker && sudo snap enable docker
> ```

Ensuite, **fermer la session Ubuntu et se reconnecter** (ou redémarrer). C'est obligatoire : sans ça, le groupe n'est pas pris en compte.

Vérification (sans `sudo`) :

```bash
docker ps
docker compose version
```

### 2.5 Git

```bash
sudo apt install -y git
git config --global user.name "Prénom Nom"
git config --global user.email "votre-email@exemple.fr"   # le même que sur GitHub
```

Pour pousser sur GitHub en HTTPS, il faut un **token d'accès personnel** (le mot de passe GitHub ne marche pas) : GitHub > Settings > Developer settings > Personal access tokens. Git le demandera au premier `git push`, à la place du mot de passe.

### 2.6 DBeaver

Installer **DBeaver Community** : https://dbeaver.io/download/ (ou via le Centre d'applications Ubuntu).

### Windows

Le plus simple et le plus proche des postes du lycée est **WSL 2** :

1. Installer WSL 2 avec Ubuntu 24.04 (`wsl --install -d Ubuntu-24.04` dans PowerShell en administrateur).
2. Installer **Docker Desktop** et activer l'intégration WSL (Settings > Resources > WSL Integration).
3. Dans le terminal Ubuntu de WSL, suivre toutes les étapes ci-dessus (sauf 2.4, géré par Docker Desktop).
4. Cloner le projet **dans le système de fichiers Linux** (`~/...`), pas dans `/mnt/c/...` (beaucoup trop lent).
5. DBeaver s'installe côté Windows, la connexion à `127.0.0.1:5433` fonctionne de la même façon.

---

## 3. Installer le projet

À faire une fois, après avoir installé les prérequis.

### 3.1 Récupérer le code

```bash
git clone https://github.com/SIO-La-Coliniere/course-solidaire-web.git
cd course-solidaire-web
git checkout develop
```

> On travaille toujours à partir de `develop`, jamais directement sur `main` (voir [Conventions Git](#7-conventions-git)).

### 3.2 Installer les dépendances PHP

```bash
composer install
```

Cela crée le dossier `vendor/` (non versionné). Si Composer signale une extension manquante (`ext-pdo_pgsql`, `ext-intl`…), revoir l'étape [2.1](#21-php-85-et-ses-extensions).

### 3.3 Créer son fichier `.env.local`

Le fichier `.env` (versionné) contient des valeurs d'exemple. Votre configuration personnelle va dans **`.env.local`**, qui est ignoré par Git : **on ne le commite jamais**.

```bash
cat > .env.local <<'EOF'
# Configuration locale, ignorée par Git : ne jamais commiter ce fichier.
DATABASE_URL="postgresql://course_solidaire:ChangeMe@127.0.0.1:5433/course_solidaire?serverVersion=19&charset=utf8"
EOF
```

Les identifiants doivent correspondre à ceux de `compose.yaml` (voir ci-dessous).

### 3.4 Lancer la base de données (conteneur PostgreSQL)

```bash
docker compose up -d --wait
```

- `-d` : le conteneur tourne en arrière-plan.
- `--wait` : la commande attend que PostgreSQL soit réellement prêt.

Au **premier lancement**, Docker télécharge l'image `postgres:19-alpine`, puis PostgreSQL crée automatiquement :

| | |
|---|---|
| Conteneur | `course-solidaire-db` |
| Base | `course_solidaire` |
| Utilisateur | `course_solidaire` |
| Mot de passe | `ChangeMe` |

Il n'y a **pas besoin de créer l'utilisateur à la main** : l'image PostgreSQL le fait à partir des variables de `compose.yaml`.

Les données sont conservées dans un **volume Docker** (`course-solidaire-web_database_data`) : elles survivent à l'arrêt et au redémarrage du conteneur.

Vérification :

```bash
docker compose ps     # STATUS doit afficher "Up ... (healthy)"
```

### 3.5 Créer les bases et la structure

```bash
symfony console doctrine:database:create --if-not-exists              # base de dev (existe déjà normalement)
symfony console doctrine:database:create --if-not-exists --env=test   # base de test : course_solidaire_test
symfony console doctrine:migrations:migrate -n                        # crée les tables
symfony console doctrine:fixtures:load -n                             # remplit avec des données de test
```

> `doctrine:fixtures:load` **vide la base** avant de la remplir. C'est voulu en dev.

### 3.6 Lancer l'application

```bash
symfony serve -d --no-tls
```

Ouvrir http://127.0.0.1:8000. Tant qu'aucune page n'existe, Symfony affiche « Welcome to Symfony! ».

C'est bon, vous pouvez coder.

### Récapitulatif (installation complète)

```bash
git clone https://github.com/SIO-La-Coliniere/course-solidaire-web.git
cd course-solidaire-web
git checkout develop
composer install
# créer .env.local (voir 3.3)
docker compose up -d --wait
symfony console doctrine:database:create --if-not-exists
symfony console doctrine:database:create --if-not-exists --env=test
symfony console doctrine:migrations:migrate -n
symfony console doctrine:fixtures:load -n
symfony serve -d --no-tls
```

---

## 4. Se connecter à la base avec DBeaver

Le conteneur doit être démarré (`docker compose ps`).

1. **Base de données > Nouvelle connexion**, choisir **PostgreSQL**, puis Suivant.
2. Onglet **Principal** :

   | Champ | Valeur |
      |---|---|
   | Se connecter par | Hôte |
   | Hôte | `127.0.0.1` (pas `localhost`) |
   | Port | **`5433`** |
   | Base de données | `course_solidaire` |
   | Authentification | Database Native |
   | Nom d'utilisateur | `course_solidaire` |
   | Mot de passe | `ChangeMe` (cocher « Enregistrer le mot de passe ») |

3. Onglet **PostgreSQL** : cocher **« Afficher toutes les bases de données »**, pour voir aussi `course_solidaire_test`.
4. **Tester la connexion**. Si DBeaver propose de télécharger le pilote PostgreSQL, accepter. Le test doit afficher `PostgreSQL 19.x`.
5. Onglet **Général** : nommer la connexion `Course solidaire (dev)`.
6. **Terminer**.

Les tables se trouvent dans `course_solidaire > Schémas > public > Tables`. Elles apparaissent après `doctrine:migrations:migrate` (clic droit > Rafraîchir si besoin).

> **On ne modifie jamais la structure de la base depuis DBeaver** (créer une table, ajouter une colonne…). La structure évolue uniquement par les migrations Doctrine, sinon les bases de l'équipe ne sont plus identiques. DBeaver sert à **consulter** les données et à tester des requêtes.

---

## 5. Travailler au quotidien

### Démarrer / arrêter

```bash
docker compose up -d --wait     # démarrer la base
symfony serve -d --no-tls       # démarrer l'application
symfony server:stop             # arrêter l'application
docker compose stop             # arrêter la base (les données sont conservées)
```

### Après chaque `git pull`

Un collègue a pu ajouter des dépendances, des migrations ou des fixtures :

```bash
composer install
symfony console doctrine:migrations:migrate -n
symfony console doctrine:fixtures:load -n
```

### Commandes utiles

```bash
# Symfony
symfony console make:controller             # créer un contrôleur
symfony console make:entity                 # créer ou modifier une entité
symfony console make:form                   # créer un formulaire
symfony console debug:router                # lister les routes
symfony console cache:clear                 # vider le cache
symfony server:log                          # voir les logs du serveur

# Base de données
symfony console make:migration              # générer une migration après modification d'une entité
symfony console doctrine:migrations:migrate # appliquer les migrations
symfony console doctrine:migrations:status  # état des migrations
symfony console doctrine:schema:validate    # vérifier que les entités et la base correspondent
symfony console doctrine:fixtures:load      # recharger les données de test

# Docker
docker compose ps                           # état du conteneur
docker compose logs -f database             # logs de PostgreSQL
docker compose exec database psql -U course_solidaire course_solidaire   # console SQL dans le conteneur
docker compose down                         # supprimer le conteneur (les données restent dans le volume)
docker compose down -v                      # supprimer le conteneur ET les données

# Qualité
php bin/phpunit                             # lancer les tests
composer audit                              # failles connues dans les dépendances
```

### Emails

Pour l'instant, les emails passent par Symfony Messenger en **asynchrone** : ils sont mis en file d'attente dans la base, puis envoyés par un worker qu'il faut lancer à part :

```bash
symfony console messenger:consume async -vv
```

Sans ce worker, **aucun email ne part**. (Ce fonctionnement est à rediscuter en équipe.)

---

## 6. Comptes de test

Créés par les fixtures (`doctrine:fixtures:load`). Mot de passe commun : `password`.

| Rôle | Email |
|---|---|
| Organisateur | `orga@test.fr` |
| Élève | `eleve@test.fr` |
| Professeur | `prof@test.fr` |
| Professeur d'EPS | `prof-eps@test.fr` |

> Ces comptes seront disponibles une fois l'authentification réalisée (sprint 1). Tenir ce tableau à jour.

Les parents n'ont pas de compte : ils passent par un lien envoyé par email.

---

## 7. Conventions Git

### Branches

| Branche | Rôle |
|---|---|
| `main` | Version stable. **Jamais de commit ni de push direct.** |
| `test` | Recette : version candidate, testée et validée avant de passer sur `main`. **Pas de commit direct.** |
| `develop` | Branche de travail commune. |
| `feature/<ID>-nomFeature` | Une user story. Ex. `feature/O10-saisiePassage` |
| `fix/nomFix` | Une correction. Ex. `fix/calculTotalDons` |

Le code circule toujours dans le même sens, par pull request :

```
feature/... ──► develop ──► test ──► main
fix/...     ──┘
```

> La branche `test` n'a rien à voir avec l'environnement Symfony `test` (`APP_ENV=test`, base `course_solidaire_test`) utilisé par PHPUnit : même nom, deux choses différentes.

### Cycle de travail

```bash
git checkout develop
git pull                                    # partir de la dernière version
git checkout -b feature/O10-saisiePassage   # créer sa branche
# ... coder, puis commiter régulièrement ...
git add <fichiers>
git commit -m "O10 - ajout du formulaire de saisie par dossard"
git push -u origin feature/O10-saisiePassage
```

Puis, sur GitHub : ouvrir une **pull request vers `develop`** (et non vers `test` ou `main`), qui doit être **relue et validée par un autre membre** avant le merge.

Quand `develop` contient un ensemble de fonctionnalités à valider (en fin de sprint par exemple), on ouvre une pull request `develop` → `test`. Une fois la recette validée sur `test`, pull request `test` → `main`.

### Messages de commit

En français, avec l'ID de la user story et la modification effectuée :

```
O10 - ajout du formulaire de saisie par dossard
E6 - affichage du prénom seul sur la page de parrainage
fix - correction du calcul du total des dons
```

Un commit = une modification cohérente.

### À ne jamais commiter

- `.env.local` et tout fichier contenant un mot de passe ou un secret.
- `vendor/`, `var/` (déjà ignorés).
- Les réglages d'IDE (`.idea/`, `.vscode/`, déjà ignorés).

`composer.lock` est **toujours** commité : il garantit que tout le monde a exactement les mêmes versions de dépendances.

---

## 8. Conventions de code et de base de données

### Code PHP (PSR-12)

- Classes et entités : PascalCase, au singulier, en français : `Inscription`, `Edition`, `PromesseDon`.
- Méthodes et variables : camelCase : `getNombreTours()`, `$montantTotal`.
- Constantes : `MAJUSCULES_SNAKE_CASE`.
- Suffixes : `Controller`, `Type` (formulaires), `Voter`, `Repository`.

### Base de données

| Élément | Convention | Exemple |
|---|---|---|
| Table | `t_nom`, au singulier | `t_inscription` |
| Clé primaire | `id_nom` | `id_inscription` |
| Clé étrangère | même nom que la clé primaire référencée | `id_edition` dans `t_inscription` |
| Colonne | snake_case, nom explicite | `numero_dossard` |
| ManyToMany simple | `t_table1_table2` | `t_classe_professeur` |
| Association porteuse de données | `t_verbe` (vraie entité) | `t_affecter` |

Côté PHP, les propriétés restent en camelCase (`$numeroDossard`) : la conversion en snake_case est automatique.

**Doctrine ne respecte pas ces noms par défaut** : il faut les préciser dans chaque entité.

```php
#[ORM\Entity(repositoryClass: InscriptionRepository::class)]
#[ORM\Table(name: 't_inscription')]
class Inscription
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_inscription')]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $numeroDossard = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'id_edition', referencedColumnName: 'id_edition', nullable: false)]
    private ?Edition $edition = null;
}
```

```php
#[ORM\ManyToMany(targetEntity: Professeur::class)]
#[ORM\JoinTable(name: 't_classe_professeur')]
#[ORM\JoinColumn(name: 'id_classe', referencedColumnName: 'id_classe')]
#[ORM\InverseJoinColumn(name: 'id_professeur', referencedColumnName: 'id_professeur')]
private Collection $professeurs;
```

> La table `messenger_messages` est une table technique de Symfony : elle ne suit pas la convention `t_`, c'est normal.

### Sécurité et RGPD

- Protection CSRF et validation sur tous les formulaires.
- Les droits d'accès passent par des **voters** (notamment pour les infos de santé, stockées séparément de l'inscription).
- Ne jamais afficher plus de données personnelles que nécessaire.
- Accessibilité (RGAA) : contrastes, navigation au clavier, un label sur chaque champ.
- Interfaces **mobile first**.

---

## 9. Migrations et fixtures

### Migrations

La structure de la base évolue **uniquement** par migrations Doctrine :

1. Modifier ou créer l'entité (`symfony console make:entity`).
2. Générer la migration : `symfony console make:migration`.
3. **Relire le SQL généré** dans `migrations/VersionXXXX.php` (noms de tables et de colonnes conformes aux conventions).
4. L'appliquer : `symfony console doctrine:migrations:migrate`.
5. Commiter la migration **avec** l'entité concernée.

**Ne jamais modifier une migration déjà mergée dans `develop`** : en créer une nouvelle.

### Fixtures

- Dans `src/DataFixtures/`, une classe par domaine (ex. `EditionFixtures`, `InscriptionFixtures`).
- **Données uniquement inventées.**
- Couvrir tous les cas : une édition en cours et une clôturée, des inscriptions dans chaque statut, des dons fixes et par tour dans chaque statut, des passages.
- Les fixtures sont mises à jour **dans la même pull request** que la migration.

---

## 10. Dépannage

**`permission denied while trying to connect to the docker API`**
Votre utilisateur n'est pas dans le groupe `docker`, ou la session n'a pas été rouverte depuis. Voir [2.4](#24-docker), puis se déconnecter et se reconnecter.

**`Bind for 127.0.0.1:5433 failed: port is already allocated`**
Un autre programme utilise déjà le port 5433. Trouver lequel avec `ss -ltnp | grep 5433` ou `docker ps`, puis l'arrêter.

**`could not find driver`**
L'extension PostgreSQL de PHP manque : `sudo apt install php8.5-pgsql`.

**`password authentication failed for user "course_solidaire"`**
- Vérifier la `DATABASE_URL` dans `.env.local`.
- Si les identifiants de `compose.yaml` ont changé : PostgreSQL ne crée l'utilisateur qu'au **premier** démarrage. Il faut recréer le volume (efface les données de dev) :
  ```bash
  docker compose down -v
  docker compose up -d --wait
  ```
  puis refaire l'étape [3.5](#35-créer-les-bases-et-la-structure).

**`Connection refused` sur le port 5433**
Le conteneur n'est pas démarré : `docker compose up -d --wait`.

**DBeaver se connecte à une autre base**
Vérifier le port : **5433**, pas 5432.

**Composer affiche des dizaines de `Deprecation Notice` ou `Command "self-update" is not defined`**
C'est le paquet Ubuntu `composer`, trop ancien. Le remplacer par la version officielle (voir [2.2](#22-composer-version-officielle)).

**`symfony serve` utilise la mauvaise version de PHP**
Vérifier avec `symfony local:php:list` : la version marquée `*` doit être 8.5. Le fichier `.php-version` doit être présent à la racine du projet.

**Les migrations échouent après un `git pull`**
Si votre base est dans un état incohérent, la repartir de zéro (efface les données de dev) :
```bash
symfony console doctrine:database:drop --force
symfony console doctrine:database:create
symfony console doctrine:migrations:migrate -n
symfony console doctrine:fixtures:load -n
```
