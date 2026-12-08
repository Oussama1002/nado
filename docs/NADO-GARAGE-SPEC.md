# Nado Garage — Implementation Spec

**Status:** ready for implementation
**Owner:** TBD
**Domain:** nado.ma (FR primary, AR mirror)
**Depends on:** `Client` auth + roles, `Brand`/`Modele` taxonomy, `Setting` + `feature_on()`, `WhatsAppService`, Argus Nado (Phase 1+)

Read `AGENTS.md` first. Follow its conventions (inline CSS/JS in Blade, separate-docroot rule, migration-per-file, feature-flag discipline, settings seeding, bilingual).

---

## 0. Why we're building this

Moroccan buyers and owners have **nowhere trustworthy** to ask "ma Clio fait un bruit à 60 km/h, c'est quoi ?" — they google it and land on French forums written for the French market, where parts, fuel grade and road conditions differ. Nado Garage turns that question into a Nado-owned, publicly indexed thread answered by a verified Moroccan mechanic.

**Business goals**
1. **SEO moat** — every question is a long-tail landing page Google loves (`"bruit volant Clio 4 60 km/h"`, `"consommation Dacia Logan 1.5 dCi"`, `"carte grise prénom erreur"`). Compound traffic.
2. **Trust lever** — "experts vérifiés" is a brand moat Avito can't match.
3. **Funnel back to Achat / Vente** — Every answer links to matching Nado listings + Argus prices.
4. **Pro acquisition** — Mechanics who answer become Pro accounts (D-tier monetization later).

**Non-goals (v1)**
- No voting system in v1. Admin moderation + accepted-answer flag is enough.
- No private messaging between asker and expert.
- No paywall. All public, all free.
- No AI-generated answers. Humans only.

---

## 1. Concepts & roles

| Role | Can … |
|---|---|
| **Visitor** (not logged in) | Browse all published questions + answers. Ask a question (email-confirmed via signed URL, same pattern as `Client\Auth\RegisterController::verifyEmail`). |
| **Client** (logged in) | Same as visitor, but questions are attached to their account. Receive WhatsApp when their question gets an answer. |
| **Expert** (`clients.is_expert = true`, set by admin) | Answer questions. Has a public profile page. Earns badges. |
| **Admin** | Verify experts (CIN + certificat upload). Approve/reject every question + answer before it goes public. |

A **Question** has a title, body, optional `brand_id` / `modele_id`, a required `topic` (moteur · boîte · électronique · carrosserie · entretien · administratif · achat · vente), `locale` (`fr`/`ar`), and a `status` (`pending` → `published` → `closed`). Questions are soft-deleted.

An **Answer** has a body, belongs to a Question + an Expert, has `status` (`pending`/`published`/`rejected`), and can be `accepted` (one per Question max, set by asker or admin).

A **TagModele** pivot lets a question tag multiple models (e.g. "problème commun aux Clio 3 et Clio 4") — but v1 can ship with just one `modele_id` FK.

---

## 2. Routes

Add to `routes/web.php` under `feature:garage.enabled`:

```php
Route::middleware('feature:garage.enabled')->group(function () {
    // Hub & listing
    Route::get('/garage', [GarageController::class, 'index'])->name('garage.index');
    Route::get('/garage/questions', [GarageController::class, 'list'])->name('garage.list');
    Route::get('/garage/question/{slug}', [GarageController::class, 'show'])->name('garage.show');

    // Ask flow
    Route::get('/garage/poser', [GarageAskController::class, 'form'])->name('garage.ask');
    Route::post('/garage/poser', [GarageAskController::class, 'store'])
        ->middleware('throttle:5,10')->name('garage.ask.store');
    Route::get('/garage/confirmer/{id}', [GarageAskController::class, 'confirm'])
        ->middleware('signed')->name('garage.ask.confirm');

    // Answer (auth:client + is_expert)
    Route::post('/garage/question/{question}/answer', [GarageAnswerController::class, 'store'])
        ->middleware(['auth:client', 'throttle:20,60'])->name('garage.answer.store');
    Route::post('/garage/question/{question}/answer/{answer}/accept', [GarageAnswerController::class, 'accept'])
        ->middleware('auth:client')->name('garage.answer.accept');

    // Expert profile (public)
    Route::get('/garage/expert/{slug}', [GarageController::class, 'expert'])->name('garage.expert');

    // Expert application (auth:client)
    Route::get('/garage/devenir-expert', [GarageExpertController::class, 'form'])
        ->middleware('auth:client')->name('garage.expert.apply');
    Route::post('/garage/devenir-expert', [GarageExpertController::class, 'submit'])
        ->middleware(['auth:client', 'throttle:3,60'])->name('garage.expert.submit');
});

// Admin
Route::prefix('admin')->middleware(['auth:admin', 'role:admin'])->group(function () {
    Route::prefix('garage')->name('admin.garage.')->group(function () {
        Route::get('/',              [Admin\GarageAdminController::class, 'index'])->name('index');
        Route::get('/questions/{question}', [Admin\GarageAdminController::class, 'review'])->name('review');
        Route::post('/questions/{question}/publish', [Admin\GarageAdminController::class, 'publish'])->name('publish');
        Route::post('/questions/{question}/reject',  [Admin\GarageAdminController::class, 'reject'])->name('reject');
        Route::post('/answers/{answer}/publish',     [Admin\GarageAdminController::class, 'publishAnswer'])->name('answer.publish');
        Route::post('/answers/{answer}/reject',      [Admin\GarageAdminController::class, 'rejectAnswer'])->name('answer.reject');
        Route::get('/experts',       [Admin\GarageExpertAdminController::class, 'index'])->name('experts');
        Route::post('/experts/{client}/approve', [Admin\GarageExpertAdminController::class, 'approve'])->name('experts.approve');
        Route::post('/experts/{client}/revoke',  [Admin\GarageExpertAdminController::class, 'revoke'])->name('experts.revoke');
    });
});
```

Sitemap extension: `GET /sitemap-garage.xml` → `SitemapController::garage()`.

**Slug handling:** Question slugs are generated with `Str::slug($title . '-' . $id)` and are permanent. 301 redirect from any mismatched slug to the canonical.

---

## 3. Data model

### 3.1 New migrations (idempotent; `Schema::hasTable` guard)

```php
// 2026_12_08_000001_add_is_expert_to_clients.php
Schema::table('clients', function (Blueprint $t) {
    if (! Schema::hasColumn('clients', 'is_expert')) {
        $t->boolean('is_expert')->default(false)->index();
        $t->string('expert_slug', 140)->nullable()->unique();
        $t->string('expert_title', 160)->nullable();   // "Mécanicien · Casablanca"
        $t->text('expert_bio')->nullable();
        $t->string('expert_cin_path', 255)->nullable();      // private disk
        $t->string('expert_certificat_path', 255)->nullable();
        $t->timestamp('expert_approved_at')->nullable();
    }
});
```

```php
// 2026_12_08_000002_create_garage_questions_table.php
Schema::create('garage_questions', function (Blueprint $t) {
    $t->id();
    $t->string('title', 220);
    $t->string('slug', 240)->unique();
    $t->text('body');
    $t->string('locale', 2)->default('fr')->index();
    $t->string('topic', 32)->index(); // moteur|boite|electronique|carrosserie|entretien|administratif|achat|vente
    $t->unsignedBigInteger('brand_id')->nullable()->index();
    $t->unsignedBigInteger('modele_id')->nullable()->index();
    $t->unsignedSmallInteger('year')->nullable();
    // Asker (either linked client or an email-only visitor)
    $t->unsignedBigInteger('client_id')->nullable()->index();
    $t->string('asker_name', 160)->nullable();
    $t->string('asker_email', 190)->nullable();
    $t->string('asker_phone', 32)->nullable();
    $t->boolean('email_confirmed')->default(false);
    // Lifecycle
    $t->enum('status', ['pending', 'published', 'rejected', 'closed'])->default('pending')->index();
    $t->timestamp('published_at')->nullable();
    $t->unsignedInteger('answers_count')->default(0);
    $t->unsignedInteger('views_count')->default(0);
    $t->unsignedBigInteger('accepted_answer_id')->nullable();
    $t->string('ip', 45)->nullable();
    $t->softDeletes();
    $t->timestamps();

    $t->index(['status', 'published_at'], 'garage_q_pub');
    $t->index(['topic', 'status']);
    $t->index(['brand_id', 'modele_id', 'status']);
});
```

```php
// 2026_12_08_000003_create_garage_answers_table.php
Schema::create('garage_answers', function (Blueprint $t) {
    $t->id();
    $t->unsignedBigInteger('question_id')->index();
    $t->unsignedBigInteger('expert_id')->index(); // FK → clients.id where is_expert = true
    $t->text('body');
    $t->enum('status', ['pending', 'published', 'rejected'])->default('pending')->index();
    $t->timestamp('published_at')->nullable();
    $t->unsignedInteger('helpful_count')->default(0); // reserved for future voting
    $t->string('ip', 45)->nullable();
    $t->softDeletes();
    $t->timestamps();

    $t->index(['question_id', 'status']);
});
```

### 3.2 Models

- `App\Models\GarageQuestion` — soft deletes, relations: `client()`, `brand()`, `modele()`, `answers()`, `acceptedAnswer()`, `expert()` (through acceptedAnswer). Scopes: `published()`, `byTopic($t)`, `forModel($modelId)`.
- `App\Models\GarageAnswer` — soft deletes, relations: `question()`, `expert()` (Client with `is_expert = true`).
- `Client` — add `is_expert`, `expert_slug`, `expert_title`, `expert_bio` to `$fillable`. Add relations: `expertAnswers()`, `expertQuestions()` (asked).

### 3.3 Reused tables (no changes)

- `clients` — asker + expert on the same table, `is_expert` toggles role.
- `brands`, `models` — optional FK for topic tagging.
- `settings` — flags + knobs.
- `whatsapp_*` — answer-posted notifications reuse the existing template infrastructure (see §6 — needs **two new approved templates**).

### 3.4 Settings seeded (new group `garage`)

| Key | Type | Default | Purpose |
|---|---|---|---|
| `garage.enabled` | bool | `false` | Master kill-switch |
| `garage.visitor_can_ask` | bool | `true` | Non-logged-in users can ask (email-confirmed) |
| `garage.require_moderation` | bool | `true` | Admin must publish each Q and A |
| `garage.answer_token_cost` | int | `0` | Tokens charged to the expert per answer (reserved) |
| `garage.answer_accepted_reward` | int | `20` | Tokens earned by expert on accepted answer |
| `garage.max_body_chars` | int | `5000` | Max body size |
| `garage.min_body_chars` | int | `30` | Min body size |
| `garage.whatsapp_notify_on_answer` | bool | `true` | Send WA to asker when a new answer is published |

Add in `SettingsController::GROUPS`:
```php
'garage' => ['label' => 'Nado Garage', 'icon' => 'bi-wrench-adjustable-circle'],
```

---

## 4. Controllers

### 4.1 `App\Http\Controllers\GarageController`

```php
public function index()                           // /garage — hub: top topics, 6 latest answered Q, 6 top experts
public function list(Request $r)                  // /garage/questions — paginated, filters: topic, brand, model, locale, answered (yes/no)
public function show($slug)                       // /garage/question/{slug} — the Q+A thread
public function expert($slug)                     // /garage/expert/{slug} — expert profile + their answers
```

`show()` increments `views_count` using `::increment()` to avoid write-amplification. Caches each thread for 10 min (`Cache::remember`), busted on new answer or edit.

### 4.2 `App\Http\Controllers\GarageAskController`

- `form()` — show ask form. If `?brand=X&model=Y` present, prefill.
- `store(Request $r)` — validate (title 10–220, body 30–5000, topic required, honeypot), rate-limit, create `GarageQuestion` in `pending` with `email_confirmed = false`. Send signed-URL confirmation email (60-min TTL, pattern from `verifyEmail`). If `auth('client')`, auto-confirm.
- `confirm($id)` — set `email_confirmed = true`. Flash "merci, en attente de modération". Redirect to `/garage`.

### 4.3 `App\Http\Controllers\GarageAnswerController`

- `store(Question, Request)` — gate: `$user->is_expert`. Validate body. Create `pending` Answer. If `garage.require_moderation` is off, auto-publish.
- `accept(Question, Answer)` — gate: question's `client_id` matches current client OR admin. Set `questions.accepted_answer_id`. Grant `garage.answer_accepted_reward` tokens via `TokenService::grant()` if the expert hasn't already been rewarded for this Q.

### 4.4 `App\Http\Controllers\GarageExpertController`

- `form()` — show "devenir expert" page.
- `submit(Request)` — accept CIN + certificat uploads (private disk `storage/app/expert`), free-text `title` + `bio`. Create a `pending` admin notification (`AdminNotifications::expertApplication($client)`). Email `contact@nado.ma`.

### 4.5 `App\Http\Controllers\Admin\GarageAdminController`

- `index()` — board: pending questions, pending answers, reports.
- `review(Question)` — Q detail + pending answers.
- `publish(Question)` / `reject(Question)` — flip status; on publish, set `published_at`, generate slug, enqueue `GarageQuestionPublished` event (hooks sitemap regen).
- `publishAnswer(Answer)` / `rejectAnswer(Answer)` — same; on publish, increment `question.answers_count`, fire `AnswerPublished` → WhatsApp to asker.

### 4.6 `App\Http\Controllers\Admin\GarageExpertAdminController`

- `index()` — list `is_expert`-pending clients + currently-approved experts.
- `approve(Client)` — set `is_expert = true`, generate `expert_slug` from name, set `expert_approved_at`.
- `revoke(Client)` — unset. Their past answers stay but get a "ancien expert" badge.

---

## 5. Views

```
resources/views/garage/
├── index.blade.php                    # /garage hub
├── list.blade.php                     # /garage/questions
├── show.blade.php                     # /garage/question/{slug}  ← money page
├── ask.blade.php                      # /garage/poser
├── expert.blade.php                   # /garage/expert/{slug}
├── apply.blade.php                    # /garage/devenir-expert
└── _partials/
    ├── question_card.blade.php
    ├── answer_card.blade.php
    ├── expert_card.blade.php
    ├── topic_pills.blade.php
    ├── ask_cta.blade.php
    ├── jsonld_qapage.blade.php        # Schema.org QAPage
    └── faq_strip.blade.php

resources/views/admin/garage/
├── index.blade.php                    # moderation board
├── review.blade.php                   # single Q + its pending answers
├── experts.blade.php                  # expert applications + approved experts
```

### 5.1 `show.blade.php` sections (top to bottom)

1. Breadcrumb: Accueil · Nado Garage · {{ topic }} · {{ model or "général" }}
2. Question header: title, topic pill, brand/model badges, locale flag, asker (first-name only), date, views.
3. Question body (paragraph).
4. Accepted answer (if any) — pinned at top with "Réponse acceptée" badge.
5. Other answers — chronological.
6. If `auth('client') && user->is_expert`: answer form.
7. Related: 3 similar questions (same model or topic), 3 matching listings (Achat filtered query), link to Argus model page (if `brand`+`model` set).
8. JSON-LD `QAPage` + `BreadcrumbList`.
9. Mobile-friendly, viewport meta, bilingual, inline CSS (project rules).

### 5.2 Rendering rules (per AGENTS.md)

- Inline CSS in `<style>` blocks per file.
- Use Lucide icons already loaded.
- `<meta name="viewport">` on every standalone page.
- All strings via `__('garage.*')`.
- Inline SVG where icons/charts needed.
- RTL: `html[dir="rtl"]` overrides for answer alignment + topic pills.

---

## 6. i18n

New lang namespace `garage`. Create `lang/fr/garage.php` and `lang/ar/garage.php` with full parity. Suggested top-level keys:

```
nav, crumb, hub (seo + hero + tiles), list (filters + empty),
show (header + badges + answer + accepted + similar + jsonld),
ask (form + fields + errors + confirmation),
expert (profile + bio + stats + cta),
apply (form + fields),
topics (one key per topic slug → label)
```

Topic labels — FR / AR:

| slug | FR | AR |
|---|---|---|
| `moteur` | Moteur | المحرك |
| `boite` | Boîte de vitesses | علبة السرعة |
| `electronique` | Électronique | الإلكترونيات |
| `carrosserie` | Carrosserie | الهيكل |
| `entretien` | Entretien | الصيانة |
| `administratif` | Administratif (carte grise, …) | الإدارة (البطاقة الرمادية…) |
| `achat` | Conseils d'achat | نصائح للشراء |
| `vente` | Conseils de vente | نصائح للبيع |

### Nav entry
Insert **"Garage"** FR / **"الكراج"** AR between "Prix" and "Vente" in **all 6 navbar copies**. Gated by `garage.enabled`.

---

## 7. SEO

### 7.1 URLs
Clean, kebab-case, locale-neutral:
- `/garage` — hub
- `/garage/questions?topic=moteur&brand=dacia` — list
- `/garage/question/bruit-volant-clio-4-a-60-km-h-142`

### 7.2 `<title>` / `<meta description>`
Example FR: *"Bruit du volant à 60 km/h sur Clio 4 — Nado Garage"*. Description = first 160 chars of question body (clean).

### 7.3 JSON-LD
`_partials/jsonld_qapage.blade.php` emits a Schema.org `QAPage` with:
- `mainEntity`: `Question` + `suggestedAnswer`[] + `acceptedAnswer` (if any)
- Each answer includes `author` → `Person` (expert name + slug URL) + `datePublished`

This is the single biggest SEO win — Google renders Q&A rich results above regular links.

### 7.4 Sitemap
Extend `SitemapController` with `garage()` returning every published question + every expert profile.

### 7.5 Canonical + hreflang
Already-standard pattern from Argus. Questions exist in exactly one locale (FR or AR), so no `alternate hreflang` between locales — just a self-canonical.

### 7.6 Bot anti-spam
- Honeypot field `url_optional`.
- 10-sec minimum time-on-form before submit (JS timestamp).
- Rate limit: 5 questions / 10 min per IP (route middleware).
- Email confirmation for non-logged-in asks.

---

## 8. WhatsApp notifications

**Needs 2 new Meta-approved templates** (admin creates these in WhatsApp Manager, same process as `enchere_rappel`):

1. `garage_answer_recue` — "Bonjour {{1}}, un expert Nado vient de répondre à votre question *{{2}}*. Consultez la réponse : {{3}}"
2. `garage_expert_approved` — "Bonjour {{1}}, votre profil expert sur Nado Garage est approuvé. Consultez votre page : {{2}}"

Both need FR + AR versions.

Wire them in:
- `GarageAdminController@publishAnswer` → `WhatsAppService::sendTemplate($asker->phone, 'garage_answer_recue', $locale, [...])` (behind `garage.whatsapp_notify_on_answer`).
- `GarageExpertAdminController@approve` → send `garage_expert_approved`.

Honor the locale-aware template-name pattern we established for `demande_proposition_` (AR version may need the trailing underscore convention).

---

## 9. Integration touchpoints

### 9.1 Argus model page
In `resources/views/argus/model.blade.php`, before the FAQ partial, add:

```blade
@include('garage._partials.model_questions', ['modeleId' => $model['id'], 'brandId' => $brand['id']])
```

The partial renders the 5 most-recent published questions tagged with that model + a CTA "Poser une question sur ce modèle →" (prefilled).

### 9.2 Annonce detail page
In `annonces/detail.blade.php`, under the seller chat panel, add a side tile: "**Une question sur ce véhicule ?**" → links to `/garage/poser?brand=X&model=Y`.

### 9.3 Front page
Below "Services" or near "Articles": a "Nado Garage" row — 3 latest answered questions + "Voir toutes les questions →".

### 9.4 Admin sidebar
New entry under "Modules" → "Nado Garage" (with pending-count badge).

---

## 10. Testing

Add to `tests/Feature/` (match the Argus test pattern):

1. `GarageAskFlowTest` — visitor asks → pending → confirms via signed URL → published by admin → visible publicly.
2. `GarageAnswerPermissionTest` — non-expert client gets 403 on POST answer; expert gets 200; answer stays `pending` under moderation.
3. `GarageAcceptAnswerTest` — only asker or admin can accept; token reward is granted once.
4. `GarageExpertApplicationTest` — upload creates record + admin notification; approve flips `is_expert`.
5. `GarageSEOTest` — published Q has a `QAPage` JSON-LD block that parses; thin/pending Q has `noindex`.
6. `GarageFeatureFlagTest` — all routes 404 when `garage.enabled = false`.

---

## 11. Rollout plan

### Phase 1 — Core flow (Week 1)
- 3 migrations + 2 models + Client is_expert.
- Settings seeded under `garage` group (default off).
- Routes + `GarageController`, `GarageAskController`, `GarageAnswerController`.
- Minimal Blade: `ask.blade.php`, `show.blade.php`, `list.blade.php` — no charts, no expert profile yet.
- Admin moderation board (`GarageAdminController::index/review/publish/reject`).
- Feature flag wired.
- **Ship behind `garage.enabled = false`**.

### Phase 2 — Experts (Week 2)
- `GarageExpertController` + apply view.
- `GarageExpertAdminController` + admin approval.
- Expert profile page `/garage/expert/{slug}`.
- Nav entry "Garage" / "الكراج" in all 6 navbars (feature-gated).

### Phase 3 — Integration + content (Week 3)
- Argus model-page partial `_partials/model_questions.blade.php`.
- Detail-page CTA tile.
- Home-page Garage row.
- Hub page `/garage` (topic tiles + leaderboard + latest Q).

### Phase 4 — SEO (Week 4)
- `QAPage` + `BreadcrumbList` JSON-LD.
- Sitemap extension.
- OG tags.
- Internal cross-linking (similar questions, listings-with-model, Argus model link).

### Phase 5 — WhatsApp + polish (Week 5)
- 2 new WhatsApp templates (admin creates in Business Manager).
- Wire `GarageAdminController@publishAnswer` + `GarageExpertAdminController@approve` to send.
- Token reward on accepted answer.
- Expert leaderboard (most answers / most accepted / fastest-replier of the month).
- Lighthouse + axe pass.
- Flip `garage.enabled = true` (purge LiteSpeed cache — AGENTS.md §2).

---

## 12. Explicit "do not do" list

- ❌ Don't let non-experts post answers in v1 (prevents spam flood).
- ❌ Don't auto-publish questions without email confirmation (prevents bot spam).
- ❌ Don't store uploaded CIN/certificat on the public disk — private disk `local` only (`storage/app/expert`).
- ❌ Don't add new files under `public/` — inline CSS/JS/SVG (separate-docroot, AGENTS.md §2).
- ❌ Don't scrape or import questions from other forums. Only genuine user submissions.
- ❌ Don't let the Q body contain phone numbers or email addresses in v1 — strip them before storing (basic regex) to prevent lead-leakage around the platform.
- ❌ Don't send WhatsApp before you've actually created and approved the 2 new templates — Meta will reject with `#132000` (template not found).
- ❌ Don't let admin unilaterally edit a question's body — only approve/reject. Audit trail matters here.
- ❌ Don't index `pending` questions. Respect `status` in the sitemap.
- ❌ Don't weaken CSRF or POST→GET anywhere in the ask/answer flow.

---

## 13. Acceptance criteria

v1 ships when:
1. `garage.enabled = true` → `/garage`, `/garage/questions`, `/garage/question/{slug}` all 200 in FR and AR with real data.
2. Visitor can ask a question, confirm email, see "pending moderation" message. Admin publishes it; the page becomes crawlable and shows up on sitemap-garage.xml.
3. Expert client can log in, land on the Q, submit an answer. Admin publishes it. Asker receives the `garage_answer_recue` WhatsApp.
4. Asker clicks "accepter cette réponse" → accepted answer is pinned + expert receives tokens.
5. `garage.enabled = false` → every public and admin Garage route 404s.
6. All 6 feature tests pass.
7. JSON-LD validates in Google's Rich Results Test.
8. Lighthouse SEO ≥ 95 on `/garage/question/{slug}` (desktop).
9. `php -l` + `pint` clean on every new file.
10. AR + FR lang files reach key parity.

---

## 14. Open questions

1. Can an expert be a company (dealer) or must they be an individual? V1 suggestion: **individual** — a company registers a Pro account separately and adds its mechanic staff as expert sub-accounts (future).
2. Do we show the expert's phone / WhatsApp on their public profile? V1 suggestion: **no** — only WA → direct message via the platform in a later phase. Keeps leads inside Nado.
3. Reporting UX: do we expose "Signaler cette réponse" to all visitors? V1 suggestion: **yes** — simple report form that emails contact@nado.ma.
4. Can an expert decline to appear publicly? V1 suggestion: **no** — being an expert is a public role by definition.
5. Max answers per question? V1 suggestion: **no cap** but admin moderates.

---

*Hand this file to the implementing agent along with `AGENTS.md` and `docs/ARGUS-NADO-SPEC.md` (for the integration points in §9). Build in the 5-phase order. Deviations from this spec go in the PR description.*
