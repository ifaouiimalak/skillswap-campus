# SkillSwap Campus — Projet Symfony 7 (Groupe 4)

**SkillSwap Campus** est une marketplace d'échange de compétences où étudiants et jeunes professionnels réservent des sessions de mentorat ou proposent leurs savoir-faire. Les échanges sont réglés par paiement simulé ou par portefeuille de crédits-temps (**1 heure enseignée = 1 heure réservée**).

## Équipe & Branches Git

| Membre | Périmètre principal | Entités | Branche Git |
| :--- | :--- | :--- | :--- |
| **Ifaoui Malak** (Membre 1) | Authentification, sécurité, profil & messagerie | `User`, `Message` | `feature/auth` |
| **Imene Chaibi** (Membre 2) | Catalogue, recherche multicritère, uploads & favoris | `Skill`, `Offer`, `Availability`, `LearningPath` | `feature/catalogue` |
| **Med Rayen Chaabi** (Membre 3) | Panier, réservations, workflow, QR/code & crédits-temps | `Booking`, `Session`, `Wallet`, `Transaction` | `feature/booking` |
| **Seif Badrouchi** (Membre 4) | Avis, badges, dashboard Chart.js, modération, fixtures & UI | `Review`, `Badge` | `feature/admin-ui` |

## Installation & Lancement

```bash
composer install
cp .env .env.local
# Configurer DATABASE_URL dans .env.local
php bin/console doctrine:database:create
php bin/console make:migration
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load
symfony server:start
```

## Comptes de démo (Fixtures)

Mot de passe commun : `SkillSwap@2026`
- **Admin** : `admin@skillswap.tn`
- **Staff** : `staff@skillswap.tn`
- **Membres** : `malak@skillswap.tn`, `imene@skillswap.tn`, `rayen@skillswap.tn`, `seif@skillswap.tn`

## Tests fonctionnels

```bash
php bin/phpunit
```
