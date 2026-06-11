# Paribet — Plateforme de paris sportifs fictive

Projet Symfony pédagogique (ESGI 4ème année IW 2025-2026).

> Application fictive à vocation pédagogique uniquement. Ne pas utiliser en production.

## Prérequis

- PHP 8.2+
- Composer
- Extensions PHP : `ctype`, `iconv`, `pdo_sqlite` (ou `pdo_pgsql`)

## Installation

```bash
composer install
cp .env .env.local   # si nécessaire
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
```

## Lancement

```bash
symfony server:start
# ou
php -S 127.0.0.1:8000 -t public
```

Application disponible sur http://127.0.0.1:8000

## Comptes de démonstration (fixtures)

| Email | Rôle | Mot de passe | Notes |
|-------|------|--------------|-------|
| admin@paribet.fr | Administrateur | admin123 | Dashboard KPI, audit paris, gestion utilisateurs |
| manager@paribet.fr | Gestionnaire | manager123 | CRUD événements sportifs |
| user@paribet.fr | Joueur | user123 | Solde 73 €, paris démo, demande de hausse de plafond en attente |
| suspended@paribet.fr | Joueur (suspendu) | user123 | Connexion bloquée |

## Données de démonstration

| Élément | Détail |
|---------|--------|
| Événement publié | Roland-Garros — Finale (pari en attente 20 €) |
| Événement fermé | Tour de France — Étape 12 |
| Événement terminé | Ligue 1 — Classico (1 pari gagné, 1 perdu) |
| Événement brouillon | OM — PSG (amical) |
| Jeu responsable | Demande de hausse plafond mise quotidienne (50 → 100 €, +24 h) |

## Fonctionnalités principales

### Joueur (`ROLE_USER`)
- Inscription avec contrôle d'âge (≥ 18 ans)
- Portefeuille virtuel (dépôts, historique)
- Plafonds de jeu responsable (délai 48 h pour les hausses)
- Auto-exclusion temporaire
- Paris sur événements publiés (cote figée à la prise de pari)

### Gestionnaire (`ROLE_MANAGER`)
- CRUD événements sportifs (brouillon → publié → fermé)
- Clôture avec issue gagnante et calcul des gains
- Annulation avec remboursement des paris en attente

### Administrateur (`ROLE_ADMIN`)
- Gestion des utilisateurs (rôles, suspension)
- Dashboard KPI (utilisateurs, argent dormant, volume misé, GGR)
- Audit global des paris

### API REST (publique)
- `GET /api/events` — liste des événements publiés (JSON)
- `GET /api/events/{id}` — détail d'un événement avec cotes

## Commandes utiles

```bash
# Appliquer les hausses de plafonds arrivées à échéance
php bin/console app:limits:apply-pending

# Vider et recharger les fixtures
php bin/console doctrine:fixtures:load --no-interaction

# Vérifier le container Symfony
php bin/console lint:container
```

## Architecture

Voir le document dédié : [ARCHITECTURE.md](ARCHITECTURE.md)

## Structure du projet

```
src/
├── Command/           # Commandes console (plafonds)
├── Controller/
│   ├── Admin/         # Dashboard, audit paris
│   ├── Api/           # API REST événements
│   ├── Manager/       # Gestion événements
│   └── User/          # Espace joueur
├── DTO/               # Objets de réponse API
├── Entity/            # Modèle Doctrine
├── Enum/              # Statuts, types
├── Security/Voter/    # Autorisations métier
├── Service/           # Logique métier
└── DataFixtures/      # Jeu de données de démo
```

## Base de données

Par défaut : **SQLite** (`var/data.db`).

Pour PostgreSQL, adapter `DATABASE_URL` dans `.env.local` :

```
DATABASE_URL="postgresql://user:pass@127.0.0.1:5432/paribet?serverVersion=16"
```

## Tests manuels suggérés

1. **Joueur** : se connecter, déposer 50 €, parier sur Roland-Garros
2. **Gestionnaire** : fermer puis clôturer un événement publié
3. **Admin** : consulter le dashboard KPI et l'audit des paris
4. **API** : `curl http://127.0.0.1:8000/api/events`
