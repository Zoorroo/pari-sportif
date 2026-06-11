# Architecture — Paribet

Document de présentation de l'architecture retenue pour la plateforme de paris sportifs fictive (projet pédagogique ESGI 2025-2026).

## 1. Principes directeurs

- **Contrôleurs fins** : ils orchestrent requêtes HTTP, formulaires et redirections ; la logique métier est déléguée aux services.
- **Services métier** : chaque domaine (paris, portefeuille, événements, cotes, jeu responsable) possède un service dédié injectable et testable.
- **Sécurité déclarative** : rôles Symfony (`ROLE_ADMIN`, `ROLE_MANAGER`, `ROLE_USER`) complétés par des **Voters** pour les règles fines.
- **Validation en couches** : contraintes sur les entités, les formulaires et validateurs personnalisés (`MinimumAge`).
- **Persistance Doctrine** : entités annotées, repositories avec QueryBuilder pour les requêtes complexes et la pagination.

## 2. Vue d'ensemble des couches

```
┌─────────────────────────────────────────────────────────────┐
│  Présentation (Twig + CSS)                                  │
│  templates/ — pages joueur, manager, admin, API JSON        │
└───────────────────────────┬─────────────────────────────────┘
                            │
┌───────────────────────────▼─────────────────────────────────┐
│  Contrôleurs (src/Controller/)                              │
│  Admin/ · Manager/ · User/ · Api/                           │
└───────────────────────────┬─────────────────────────────────┘
                            │
┌───────────────────────────▼─────────────────────────────────┐
│  Services métier (src/Service/)                             │
│  BettingService · WalletService · SportEventService ·       │
│  OddsCalculatorService · ResponsibleGamingService ·         │
│  RegistrationService · StatisticsService                    │
└───────────────────────────┬─────────────────────────────────┘
                            │
┌───────────────────────────▼─────────────────────────────────┐
│  Repositories + Entités (Doctrine ORM)                      │
│  src/Repository/ · src/Entity/ · migrations/              │
└─────────────────────────────────────────────────────────────┘
```

## 3. Organisation des dossiers

```
src/
├── Command/              # Tâches planifiées (ex. application des plafonds en attente)
├── Controller/
│   ├── Admin/            # Dashboard KPI, audit des paris
│   ├── Api/              # API REST publique (événements)
│   ├── Manager/          # Gestion du cycle de vie des événements
│   └── User/             # Espace joueur (paris, portefeuille, jeu responsable)
├── DTO/                  # Objets de réponse API (EventSummaryApiDto, etc.)
├── Entity/               # Modèle de données Doctrine
├── Enum/                 # Statuts métier (SportEventStatus, BetStatus, …)
├── EventListener/        # Écouteurs applicatifs (redirection par rôle, compte suspendu)
├── Form/                 # Formulaires Symfony
├── Repository/           # Accès données + QueryBuilder
├── Security/
│   ├── Voter/            # Autorisations fines (User, SportEvent, Bet)
│   ├── UserChecker.php   # Blocage auto-exclusion / compte suspendu
│   └── LoginSuccessHandler.php
├── Service/              # Logique métier
├── Validator/            # Contraintes personnalisées (MinimumAge)
└── DataFixtures/         # Jeu de données de démonstration
```

## 4. Modèle de données

### Entités principales

| Entité | Rôle |
|--------|------|
| `Utilisateur` | Compte, rôles, date de naissance, suspension |
| `SportEvent` | Événement sportif et son statut |
| `Outcome` | Issue possible d'un événement (libellé + cote courante) |
| `Bet` | Pari d'un utilisateur (montant, cote figée, statut) |
| `Wallet` | Portefeuille virtuel (solde) |
| `WalletTransaction` | Historique des mouvements (dépôt, mise, gain, remboursement) |
| `GamingLimits` | Plafonds de dépôt et de mise (quotidien / hebdomadaire) |
| `LimitModificationRequest` | Demandes de hausse de plafond en attente (délai 48 h) |
| `SelfExclusion` | Période d'auto-exclusion volontaire |

### Relations clés

- `SportEvent` 1—N `Outcome`
- `Utilisateur` 1—1 `Wallet`
- `Utilisateur` 1—N `Bet`
- `Bet` N—1 `SportEvent`, N—1 `Outcome`
- `Utilisateur` 1—1 `GamingLimits`

### Statuts métier

**Événement** (`SportEventStatus`) : `BROUILLON` → `PUBLIE` → `FERME` → `TERMINE` ou `ANNULE`

**Pari** (`BetStatus`) : `EN_ATTENTE` → `GAGNE` / `PERDU` / `ANNULE`

## 5. Services métier

### `SportEventService`
Gère le cycle de vie d'un événement : création en brouillon, publication, fermeture des paris, clôture avec issue gagnante, annulation avec remboursement.

### `BettingService`
- `placeBet()` : vérifie les règles métier, débite le portefeuille, enregistre la cote figée, recalcule les cotes.
- `settleEvent()` : attribue les gains aux paris gagnants, marque les perdants.
- `cancelPendingBets()` : rembourse les paris en attente lors d'une annulation.

### `OddsCalculatorService`
Recalcule les cotes après chaque pari selon la formule :

```
cote = total_misé_sur_l'événement / total_misé_sur_l'issue
```

Les cotes sont bornées entre **1,10** et **5,00**. La cote initiale d'une issue est **1,50**.

### `WalletService`
Création du portefeuille à l'inscription, dépôts fictifs, débit pour mise, crédit pour gains/remboursements, historique paginé.

### `ResponsibleGamingService`
- Contrôle d'âge (via validateur `MinimumAge` sur l'entité).
- Plafonds de dépôt et de mise (quotidien / hebdomadaire).
- Diminution de plafond : application immédiate.
- Augmentation de plafond : création d'une `LimitModificationRequest`, application après **48 h** via la commande `app:limits:apply-pending`.
- Auto-exclusion : blocage connexion (`UserChecker`) et paris (`assertBetAllowed`).

### `RegistrationService`
Création du compte, hash du mot de passe, initialisation du portefeuille et des plafonds par défaut.

### `StatisticsService`
Agrégations pour le dashboard admin (KPI, répartition des rôles) via QueryBuilder.

## 6. Flux métier principaux

### 6.1 Prise de pari

```
Joueur → BetController::place()
       → BettingService::placeBet()
           ├─ assertBetAllowed() (événement publié, date non dépassée,
           │                    auto-exclusion, solde, plafonds)
           ├─ WalletService::debitForBet()
           └─ OddsCalculatorService::recalculate()
```

Un pari est **refusé** si :
- l'événement n'est pas `PUBLIE` ;
- la date de début est dépassée ;
- l'utilisateur est auto-exclu ;
- le plafond de mise est atteint ;
- le solde est insuffisant.

### 6.2 Clôture d'un événement

```
Gestionnaire → SportEventController (formulaire de résultat)
             → SportEventService::settle()
             → BettingService::settleEvent()
                 ├─ paris gagnants → WalletService (GAIN)
                 └─ paris perdants → statut PERDU
```

### 6.3 Modification de plafond

```
Joueur → ResponsibleGamingController
       → ResponsibleGamingService::processLimitChanges()
           ├─ baisse → application immédiate
           └─ hausse → LimitModificationRequest (pending)

Cron / manuel → ApplyPendingLimitsCommand
              → ResponsibleGamingService::applyPendingLimits()
```

## 7. Sécurité et permissions

### Hiérarchie des rôles

```
ROLE_ADMIN  →  ROLE_MANAGER  →  ROLE_USER
```

### Contrôle d'accès

| Zone | Protection |
|------|------------|
| `/admin/*` | `ROLE_ADMIN` (access_control) |
| `/manager/*` | `ROLE_MANAGER` |
| `/users/*` | `ROLE_ADMIN` |
| `/api/*` | Accès public (lecture seule) |
| `/events/*` (consultation) | Accès public |
| `/events/{id}/bet` | `ROLE_USER` (`IsGranted` sur le contrôleur) |
| `/bets/*`, `/wallet/*`, `/responsible-gaming/*` | `ROLE_USER` |

### Voters

| Voter | Responsabilité |
|-------|----------------|
| `UserVoter` | Édition, suspension, suppression d'un utilisateur (empêche l'auto-suppression admin) |
| `SportEventVoter` | Édition, publication, fermeture, clôture, annulation selon le statut |
| `BetVoter` | Consultation d'un pari (propriétaire ou admin) |

### `UserChecker`
Exécuté avant l'authentification : bloque les comptes suspendus et les utilisateurs en période d'auto-exclusion.

## 8. API REST

Endpoints publics (firewall `api` sans authentification) :

| Méthode | Route | Description |
|---------|-------|-------------|
| `GET` | `/api/events` | Liste des événements publiés |
| `GET` | `/api/events/{id}` | Détail d'un événement avec ses issues et cotes |

Les réponses sont construites via des **DTO** (`EventSummaryApiDto`, `EventDetailApiDto`, `OutcomeApiDto`) pour découpler le modèle interne de la représentation JSON.

## 9. Pagination

Les listes volumineuses utilisent le QueryBuilder avec `setFirstResult` / `setMaxResults` :

- Événements (joueur et gestionnaire)
- Paris (joueur et audit admin)
- Utilisateurs (admin)
- Transactions du portefeuille

## 10. Fixtures et commandes

### Fixtures (`src/DataFixtures/`)

| Fixture | Contenu |
|---------|---------|
| `UtilisateurFixtures` | Admin, gestionnaire, joueur, compte suspendu |
| `SportEventFixtures` | Événements dans chaque statut + issues |
| `WalletFixtures` | Portefeuilles et transactions |
| `BetFixtures` | Paris de démonstration |
| `ResponsibleGamingFixtures` | Demande de hausse de plafond en attente |

### Commande console

```bash
php bin/console app:limits:apply-pending
```

Applique les hausses de plafonds dont le délai de carence de 48 h est écoulé.

## 11. Choix techniques

| Choix | Justification |
|-------|---------------|
| SQLite par défaut | Simplicité d'installation pour la démo ; PostgreSQL supporté via `DATABASE_URL` |
| Enums PHP 8.1+ | Typage fort des statuts métier, lisibilité |
| `bccomp` pour les montants | Comparaisons décimales fiables sur les montants en euros |
| Cote figée (`lockedOdds`) | Respect de la règle métier : la cote au moment du pari ne change jamais |
| Voters plutôt que logique dans les contrôleurs | Règles d'autorisation réutilisables et testables |
| DTO pour l'API | Exposition contrôlée des données, indépendance vis-à-vis des entités Doctrine |

## 12. Jeu responsable (implémentation)

| Règle | Implémentation |
|-------|----------------|
| Interdiction aux mineurs | `MinimumAge` (18 ans) sur `Utilisateur::dateOfBirth` + formulaire d'inscription |
| Auto-exclusion | `SelfExclusion` + `UserChecker` + blocage dans `BettingService` |
| Plafonds dépôt / mise | `GamingLimits` + vérifications dans `ResponsibleGamingService` |
| Délai 48 h sur les hausses | `LimitModificationRequest` + commande `ApplyPendingLimitsCommand` |
| Message de prévention | Composant Twig `responsible_gaming_banner.html.twig` sur les pages concernées |
