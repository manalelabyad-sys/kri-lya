# NOTES DE REPRISE — Kri Liya

> Dernière mise à jour : 18/12/2026 — arrêt volontaire (l'utilisateur part).
> Lire ceci en premier pour reprendre le travail.

---

## 1. Environnement (vérifié et fonctionnel)

| Élément | Valeur / chemin |
|---|---|
| PHP | **8.5.13** → `C:\Users\pc\Downloads\php8.5\php.exe` |
| PHP (alternative) | 8.3.37 → `C:\Users\pc\Downloads\php8,3\php.exe` |
| PHP (XAMPP, TROP VIEUX 8.0.30) | `C:\xampp\php\php.exe` — **ne pas l'utiliser** (Laravel 13 exige ≥ 8.2) |
| Composer | 2.11.3 → `C:\ProgramData\ComposerSetup\bin\composer.bat` |
| Node / npm | 24.21.0 / 11.19.0 |
| MySQL | **8.0.44**, service Windows `MySQL80` (port 3306) — **démarré** |
| Client MySQL | `C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe` |
| Git | 2.56.0 |

### Identifiants base de données
- Base : **`kri_liya`**
- Utilisateur : **`kri`@`localhost`** (privilèges limités à `kri_liya` uniquement)
- Mot de passe : voir `backend/.env` (jamais commité — ENF4)
- `root` existe aussi mais **ne pas l'utiliser** dans le projet.

---

## 2. Ce qui est TERMINÉ et testé

### Backend — `kri-liya/backend/` (Laravel **13.11**, PHP 8.5)
- ✅ Sanctum **4.5** installé + migration `personal_access_tokens` publiée et exécutée
- ✅ Laravel **Boost 2.11** installé (`composer.json` dev)
- ✅ `.env` configuré MySQL + `APP_LOCALE=fr`
- ✅ Migrations exécutées : `users` (+ `phone`, `city`, `address`, `role`, `avatar_path`),
  `cache`, `jobs`, `personal_access_tokens`
- ✅ **6 routes API** (vérifiées via `php artisan route:list --path=api`) :

| Méthode | Route | Contrôleur |
|---|---|---|
| POST | `/api/register` | `Api\AuthController@register` |
| POST | `/api/login` | `Api\AuthController@login` |
| POST | `/api/logout` | `Api\AuthController@logout` (auth:sanctum) |
| GET | `/api/me` | `Api\AuthController@me` (auth:sanctum) |
| GET | `/api/profile` | `Api\ProfileController@show` (auth:sanctum) |
| PATCH | `/api/profile` | `Api\ProfileController@update` (auth:sanctum) |

- ✅ **Testé de bout en bout** : inscription → login → token Bearer → `/api/me` → `PATCH /profile`
- ✅ Mots de passe **bcrypt** confirmés en base (`$2y$12$…`) — ENF1
- ✅ Messages de validation **en français** (`backend/lang/fr/`)
- ✅ Git initialisé, `.gitignore` vérifié : `.env`, `vendor`, `node_modules` ignorés — ENF4

### Fichiers créés
```
backend/app/Http/Controllers/Api/AuthController.php
backend/app/Http/Controllers/Api/ProfileController.php
backend/app/Http/Requests/RegisterRequest.php
backend/app/Http/Requests/LoginRequest.php
backend/app/Http/Requests/ProfileUpdateRequest.php
backend/routes/api.php
backend/database/migrations/2026_12_18_172911_add_profile_fields_to_users_table.php
backend/lang/fr/{validation,auth,pagination,passwords}.php
kri-liya/.gitignore
kri-liya/README.md
```

### Compte de test existant
- `manal@kri-liya.ma` / `Secret1234` (id 1) — sert aux tests.

---

## 3. EN COURS — maquette design (interrompue)

**Dossier :** `kri-liya/designs/`
**Brief :** `C:\Users\pc\AppData\Local\Temp\kri-liya-design-xdbwq55h.wqu\brief.md`
**Style choisi :** « Atlas Glow » — indigo `#4F46E5` (confiance) + ambre `#F59E0B`
(chaleur marocaine), gradient mesh, glassmorphism, typo **Sora** + **Inter**.

**ÉTAT : maquette TERMINÉE mais NON ÉVALUÉE** (agent arrêté avant la boucle d'évaluation).

- `designs/index.html` (~129 Ko) — 4 pages, CSS/JS inline, Google Fonts Sora+Inter,
  copie française. **Les 4 pages sont censées fonctionner** (routing, onglets,
  filtres, slider prix, menu mobile, bascule mot de passe).
- `designs/assets/` — **les 13 images sont présentes** :
  `avatar-1.jpg`, `avatar-2.jpg`, `avatar-3.jpg`, `hero-remise.jpg`,
  `objet-perceuse.jpg`, `objet-televiseur.jpg`, `objet-appareil-photo.jpg`,
  `objet-trottinette.jpg`, `objet-tente.jpg`, `objet-machine-cafe.jpg`,
  `objet-velo.jpg`, `objet-table-pliante.jpg`, `objet-outillage.jpg`
  ⚠️ Générées via AI Horde — **à contrôler visuellement** (fidélité au prompt).

**Session sous-agent design :** `ses_d75b27c20ffeYI4BHIRU8fJgFN` (**completed**)
→ reprendre avec `subagent` + ce `sessionID`, ou relancer un agent neuf sur le même brief.

Scripts d'images : `C:\Users\pc\AppData\Local\Temp\opencode\gen-horde.ps1`
(+ `gen-images.ps1`, `gen-images2.ps1`)

**4 pages :** Accueil · Annonces/Recherche · Inscription/Connexion · Profil.

---

## 4. À FAIRE ENSUITE (ordre recommandé)

1. **Ouvrir `designs/index.html`** dans le navigateur → contrôle des 4 pages à
   1440 / 768 / 390 px, puis boucle d'évaluation.
2. **Contrôler les 13 images** dans `designs/assets/` (fidélité au prompt) —
   régénérer celles qui ne collent pas (scripts `gen-*.ps1` dans Temp\opencode).
3. Corriger la **1 violation axe « heading-order »** relevée lors du QA.
4. Valider le style avec l'utilisateur.
5. **Porter la maquette vers React** (`frontend/`) : routing, `apiClient` axios
   (base `http://127.0.0.1:8000`), `AuthContext`, pages Accueil/Annonces/Auth/Profil.
6. **Sprint 2** — annonces : table `items` + `categories`, CRUD, upload photos
   (`storage/app/public`), recherche et filtres.
7. **Sprint 3** — `rental_requests` + les 6 statuts + RG3/RG4 (pas de chevauchement).
8. **Sprint 4** — `handover_records`, `disputes`, `audit_logs` (RG7).
9. **Sprint 5** — tests PHPUnit, sécurité, documentation, soutenance.

---

## 5. Commandes pour redémarrer demain

```powershell
# Backend (port 8000)
cd "C:\Users\pc\Desktop\projet de synthese\kri-liya\backend"
& "C:\Users\pc\Downloads\php8.5\php.exe" artisan serve

# Frontend (port 5173) — dans un 2ᵉ terminal
cd "C:\Users\pc\Desktop\projet de synthese\kri-liya\frontend"
npm run dev
```

> MySQL (`MySQL80`) est un service Windows : il démarre avec Windows.
> Vérifier avec `Get-Service MySQL80` s'il est `Running`.

---

## 6. Décisions validées (ne pas re-discuter)

- **Stack : React + Laravel + MySQL** (pas MongoDB) — au programme ISTA, et cela
  lève le risque de compatibilité signalé au CDC §13.1. Justifié dans le README.
- **Interface en français**, avec traduction possible (i18n) plus tard.
- **Mockup HTML d'abord**, puis portage React (choix de l'utilisateur).
- **Pas de paiement en ligne**, pas d'assurance — conforme au CDC §4.2.
