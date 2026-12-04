# CRM Immobilier

Application web de gestion de la relation client (CRM) dédiée aux professionnels de l'immobilier. Développée avec le framework [Laravel 12](https://laravel.com), elle permet de gérer biens, clients, rendez-vous, transactions, documents et utilisateurs au sein d'une interface moderne et sécurisée.

---

## Fonctionnalités principales

- **Gestion des biens immobiliers** : création, classification par type et statut, gestion des images.
- **Gestion des clients et prospects** : fiches clients, champs personnalisables, suivi des sources.
- **Rendez-vous et tâches** : planification, calendrier, suivi d'activité.
- **Demandes / inscriptions** (`inquiries`) : suivi des demandes de contact avec historique.
- **Transactions** : suivi des ventes et locations liées aux biens et aux clients.
- **Documents** : classement par catégorie, gestion des fichiers attachés.
- **Marketing** : campagnes, newsletters et statistiques d'envoi.
- **Rôles et permissions** : authentification multi-rôles via `spatie/laravel-permission` et `laravel/fortify`.
- **Journalisation** : historique des connexions, logs d'audit et sauvegardes.
- **Tableau de bord** : widgets personnalisables et rapports.
- **Authentification forte** : support de la double authentification (2FA).
- **API** : endpoints dédiés pour les intégrations externes.

---

## Stack technique

| Couche | Technologie |
|--------|-------------|
| Backend | PHP 8.2+ / Laravel 12 |
| Frontend | Blade, Tailwind CSS 3, Alpine.js, Bootstrap 5, Vite |
| Calendrier | FullCalendar |
| Graphiques | Chart.js |
| Export de données | PhpSpreadsheet, DomPDF |
| Authentification | Laravel Fortify + Sanctum |
| Permissions | Spatie Laravel Permission |
| Tests | PHPUnit |

---

## Prérequis

- PHP >= 8.2
- Composer
- Node.js & npm
- Une base de données compatible Laravel (MySQL, MariaDB, PostgreSQL, SQLite, etc.)

---

## Installation

### 1. Cloner le projet

```bash
git clone <url-du-projet>
cd crm-immobilier
```

### 2. Installer les dépendances

```bash
composer install
npm install
```

### 3. Configurer l'environnement

```bash
cp .env.example .env
php artisan key:generate
```

Modifiez le fichier `.env` avec les informations de votre base de données :

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=crm_immobilier
DB_USERNAME=root
DB_PASSWORD=votre_mot_de_passe
```

### 4. Préparer la base de données

```bash
php artisan migrate
php artisan db:seed   # optionnel, si des seeders sont définis
```

### 5. Compiler les assets

```bash
npm run build
```

Pour le développement :

```bash
npm run dev
```

### 6. Lancer le serveur

```bash
php artisan serve
```

L'application est accessible à l'adresse [http://localhost:8000](http://localhost:8000).

---

## Scripts utiles

Le projet fournit des scripts Composer prêts à l'emploi :

```bash
# Installation complète (dépendances, env, migrations, build)
composer run setup

# Lancer le serveur, la queue, les logs et Vite en parallèle
composer run dev

# Lancer les tests
composer run test
```

---

## Structure du projet

```
crm-immobilier/
├── app/
│   ├── Http/Controllers    # Contrôleurs (biens, clients, rendez-vous, etc.)
│   ├── Models              # Modèles Eloquent
│   └── helpers.php         # Fonctions utilitaires
├── database/
│   ├── migrations          # Schéma de la base de données
│   ├── seeders             # Données de démonstration
│   └── factories           # Factories de modèles
├── resources/
│   └── views               # Templates Blade
├── routes/
│   ├── web.php             # Routes web
│   └── api.php             # Routes API
├── public/                 # Assets compilés et point d'entrée
├── tests/                  # Tests PHPUnit
└── config/                 # Configuration Laravel
```

### Contrôleurs principaux

- `PropertyController` : gestion des biens immobiliers
- `ClientController` : gestion des clients
- `AppointmentController` : rendez-vous et calendrier
- `TaskController` : tâches à effectuer
- `TransactionController` : transactions (ventes/locations)
- `InquiryController` : demandes de contact
- `DocumentController` : gestion documentaire
- `CampaignController` / `NewsletterController` : marketing
- `UserController` / `RoleController` / `PermissionController` : administration utilisateurs

---

## Tests

Pour exécuter la suite de tests :

```bash
php artisan test
```

Ou via Composer :

```bash
composer run test
```

---

## Sécurité

- L'authentification est gérée par **Laravel Fortify**.
- La double authentification (2FA) est intégrée.
- Les accès sont contrôlés via des **rôles et permissions** (`spatie/laravel-permission`).
- Les mots de passe, tokens et clés doivent rester confidentiels ; ne partagez jamais le fichier `.env`.

---

## Contribution

Les contributions sont les bienvenues. Pour proposer une modification :

1. Forkez le dépôt.
2. Créez une branche dédiée (`git checkout -b feature/ma-fonctionnalite`).
3. Commitez vos changements avec des messages clairs.
4. Ouvrez une pull request.

---

## Licence

Ce projet est sous licence [MIT](https://opensource.org/licenses/MIT).









http://127.0.0.1:8000/maquette/apartments/BIEN-001



new 
http://127.0.0.1:8000/maquette/BIEN-001

## Synchronisation du statut avec Maquette

La synchronisation utilise le champ `maquette_reference` du bien. Renseignez l'identifiant exact existant dans Maquette depuis le formulaire de modification; le CRM ne déduit jamais cet identifiant depuis sa référence locale.

Configurez `MAQUETTE_STATUS_API_URL` (racine de l'application qui expose `/admin/api_status.php`) et `MAQUETTE_API_TOKEN` dans l'environnement serveur. Gardez le jeton hors du dépôt et des paramètres visibles dans le CRM. Sans jeton configuré, les changements CRM sont conservés et la tentative est marquée comme échouée.

Les mises à jour distantes sont placées dans la file Laravel après validation de la transaction CRM. En production, utilisez une connexion de file persistante, par exemple `QUEUE_CONNECTION=database`, puis exécutez un worker supervisé :

```sh
php artisan queue:work database --tries=4 --backoff=10
```

Le worker applique les délais progressifs configurés dans le job (10, 60 puis 300 secondes). Les états de synchronisation sont visibles dans la liste des biens. Le changement CRM reste enregistré même si Maquette est indisponible.

















branch : feature/commercial-multi-maquette-import













## LIEN TRANSFER TO MAQUTTE :
http://127.0.0.1:8080/maquette/35e2def5-edc8-479e-8881-cf755a4e10b7/apartments/I1A02










## NEW MAQUTTE TEST 
http://127.0.0.1:8080/maquette/10959adc-d6a7-46d5-866c-038aaf173ab1/apartments/APT-101















## plan
 هذه هي الحالة الفعلية بعد الالتزام الجديد:
تقدم مشروع Chatbot
المرحلة 0: تجهيز البيئة
مكتملة

تثبيت PHP وLaravel وSQLite وLaravel AI SDK 1.4.3.

المرحلة 1: إعداد Agent
منفذة برمجياً

إعداد تعليمات المساعد الفرنسية، تسجيل الأداة وقراءة سياق المحادثة.

المرحلة 2: البحث في CRM
منفذة وتنتظر التحقق

خدمة البحث العقاري، الفلاتر، الخصائص الديناميكية، وإرجاع البيانات العامة.

المرحلة 3: Controller وSession
لم تبدأ
استقبال رسائل الزوار وحفظ المحادثة وإرجاع الإجابات.

المرحلة 4: واجهة المحادثة
لم تبدأ
زر عائم ونافذة محادثة في جميع صفحات الموقع العام.

المرحلة 5: RAG
لم تبدأ
استرجاع أوصاف العقارات والمشاريع المنشورة دلالياً، بعد تحديد الحاجة وطريقة التخزين المناسبة لـSQLite.

المرحلة 6: الاختبارات والإطلاق
لم تبدأ