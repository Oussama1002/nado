# WhatsApp Templates — À créer / à corriger pour Meta

**Portée :** seulement les templates **DRAFT** (BROUILLON sur Meta),
**REJECTED** (à re-soumettre corrigés) et **inexistants** (à créer).
Les templates déjà **APPROVED** ne sont PAS repris ici : ils fonctionnent,
ne pas y toucher.

> ⚠️ **Note Meta importante** : un couple `name + language` est verrouillé
> à sa catégorie initiale une fois approuvé. Si un draft BROUILLON porte
> le même `name + language` qu'un template déjà APPROVED (même dans une
> autre catégorie), Meta refusera le brouillon. Dans ce cas, **supprimer
> le brouillon** sur Meta plutôt que de le soumettre. Ces cas sont listés
> en fin de document dans « Brouillons à supprimer (doublons d'approuvés) ».

---

## Table des matières

- [1. Brouillons prêts à soumettre](#1-brouillons-prêts-à-soumettre)
  - Annonces : `baisse_prix` (fr), `cartegrise_verifiee`, `relance_vente`
  - Demandes : `demande_contact`
  - Enchères : `enchere_decouverte`, `enchere_perdue`
  - Financement & reprise : `financement_simulation`, `reprise_estimation`
  - Opérations : `paiement_recu`, `rdv_essai`
  - Marketing : `nouveau_modele`
- [2. Rejetés — version corrigée](#2-rejetés--version-corrigée)
  - `baisse_prix` (ar)
- [3. À créer (inexistants chez Meta)](#3-à-créer-inexistants-chez-meta)
  - `enchere_acces_approuve` (ar)
  - `message_bienvenue` (fr)
  - `reprise_estimation` (ar)
  - **Broadcast Pros** : `nouvelle_demande_pros`, `nouvelle_annonce_pros`,
    `nouvelle_enchere_pros` (fr + ar chacun)
- [4. Brouillons à supprimer (doublons d'approuvés)](#4-brouillons-à-supprimer-doublons-dapprouvés)

**Domaine utilisé :** `autoenchere.ma`
**Règles Meta :** `{{n}}` numérotés 1,2,3… sans saut ; pas en tout début ni toute
fin ; pas de domaine dans une variable ; opt-out STOP sur tout MARKETING.

---

## 1. Brouillons prêts à soumettre

### `baisse_prix` — FR

- **Category :** MARKETING
- **Language :** fr

**Body (--- COPIER ---) :**

```
Baisse de prix sur autoenchere.ma : la {{1}} suivie passe de {{2}} a {{3}} MAD. Consultez l'annonce complete avant que le prix ne remonte.
Repondez STOP pour ne plus recevoir ces messages.
```

- `{{1}}` : `Renault Megane 2018`
- `{{2}}` : `135 000`
- `{{3}}` : `119 000`

**Footer :** `autoenchere.ma`
**Buttons :** Quick Reply `STOP` + URL `Voir l'annonce` → `https://autoenchere.ma/annonces`

---

### `cartegrise_verifiee` — FR

- **Category :** UTILITY
- **Language :** fr

**Body :**

```
Documents verifies : la carte grise de votre {{1}} a ete validee par notre equipe. L'annonce sera publiee sous 24h sur autoenchere.ma.
```

- `{{1}}` : `Dacia Logan 2019`

**Buttons :** `URL` → `Voir mon annonce` → `https://autoenchere.ma/mes-annonces`

---

### `cartegrise_verifiee` — AR

- **Category :** UTILITY
- **Language :** ar

**Body :**

```
تم التحقق من الوثائق: صودق على البطاقة الرمادية لسيارتكم {{1}} من طرف فريقنا. سيُنشر الإعلان خلال 24 ساعة على موقع autoenchere.ma.
```

- `{{1}}` : `Dacia Logan 2019`

---

### `relance_vente` — FR

- **Category :** MARKETING
- **Language :** fr

**Body :**

```
Votre annonce {{1}} totalise {{2}} vues sur autoenchere.ma. Ajoutez des photos ou baissez le prix pour attirer plus d'acheteurs interesses.
Repondez STOP pour ne plus recevoir ces messages.
```

- `{{1}}` : `Peugeot 208 2020`
- `{{2}}` : `342`

**Buttons :** Quick Reply `STOP` + URL `Modifier mon annonce` → `https://autoenchere.ma/mes-annonces`

---

### `relance_vente` — AR

- **Category :** MARKETING
- **Language :** ar

**Body :**

```
إعلانكم الخاص بـ {{1}} حقق {{2}} مشاهدة على موقع autoenchere.ma. أضيفوا صورا أو خفضوا السعر لجذب المزيد من المشترين المهتمين.
أرسلوا STOP لإيقاف هذه الرسائل.
```

- `{{1}}` : `Peugeot 208 2020`
- `{{2}}` : `342`

---

### `demande_contact` — FR

- **Category :** UTILITY
- **Language :** fr

**Body :**

```
Nouvelle demande acheteur sur votre {{1}} : {{2}}. Rappelez-le au {{3}} pour repondre, ou consultez le message complet sur autoenchere.ma.
```

- `{{1}}` : `Volkswagen Golf 7`
- `{{2}}` : `Est-ce qu'elle est encore disponible ?`
- `{{3}}` : `+212 661 23 45 67`

---

### `demande_contact` — AR

- **Category :** UTILITY
- **Language :** ar

**Body :**

```
طلب جديد من مشتر مهتم بسيارتكم {{1}}: {{2}}. اتصلوا به على الرقم {{3}} للرد، أو اطلعوا على الرسالة كاملة على موقع autoenchere.ma.
```

- `{{1}}` : `Volkswagen Golf 7`
- `{{2}}` : `هل ما زالت متوفرة؟`
- `{{3}}` : `+212 661 23 45 67`

---

### `enchere_decouverte` — FR

- **Category :** MARKETING
- **Language :** fr

**Body :**

```
Prochaine enchere autoenchere.ma : le {{1}}, {{2}} vehicules a partir de {{3}} MAD. Inscrivez-vous sur notre site pour participer a la session.
Repondez STOP pour ne plus recevoir ces messages.
```

- `{{1}}` : `jeudi 18 janvier`
- `{{2}}` : `24`
- `{{3}}` : `35 000`

**Buttons :** Quick Reply `STOP` + URL `Voir la session` → `https://autoenchere.ma/nadoautoenchere`

---

### `enchere_decouverte` — AR

- **Category :** MARKETING
- **Language :** ar

**Body :**

```
مزاد قادم على موقع autoenchere.ma: يوم {{1}}، {{2}} سيارة انطلاقا من {{3}} درهم. سجلوا على الموقع للمشاركة في الجلسة.
أرسلوا STOP لإيقاف هذه الرسائل.
```

- `{{1}}` : `الخميس 18 يناير`
- `{{2}}` : `24`
- `{{3}}` : `35 000`

---

### `enchere_perdue` — FR

- **Category :** UTILITY
- **Language :** fr

**Body :**

```
Offre depassee sur le {{1}}. Prix actuel : {{2}} MAD. Reprenez la main depuis votre espace autoenchere.ma pour placer une nouvelle offre.
```

- `{{1}}` : `Hyundai Tucson 2022`
- `{{2}}` : `178 000`

**Buttons :** `URL` → `Replacer une offre` → `https://autoenchere.ma/nadoautoenchere`

---

### `enchere_perdue` — AR

- **Category :** UTILITY
- **Language :** ar

**Body :**

```
تم تجاوز عرضكم على السيارة {{1}}. السعر الحالي: {{2}} درهم. يمكنكم تقديم عرض جديد من حسابكم على موقع autoenchere.ma.
```

- `{{1}}` : `Hyundai Tucson 2022`
- `{{2}}` : `178 000`

---

### `financement_simulation` — FR

- **Category :** UTILITY
- **Language :** fr

**Body :**

```
Simulation financement : {{1}} finance a {{2}} MAD par mois sur {{3}} mois. Un conseiller autoenchere.ma vous rappelle sous 48h.
```

- `{{1}}` : `Peugeot 3008 2021`
- `{{2}}` : `3 850`
- `{{3}}` : `60`

---

### `financement_simulation` — AR

- **Category :** UTILITY
- **Language :** ar

**Body :**

```
محاكاة التمويل: السيارة {{1}} بقيمة {{2}} درهم شهريا على مدى {{3}} شهرا. سيتصل بكم مستشار من موقع autoenchere.ma خلال 48 ساعة.
```

- `{{1}}` : `Peugeot 3008 2021`
- `{{2}}` : `3 850`
- `{{3}}` : `60`

---

### `reprise_estimation` — FR

- **Category :** UTILITY
- **Language :** fr

**Body :**

```
Estimation reprise : votre {{1}} est evaluee a {{2}} MAD. Offre valable 7 jours, repondez pour prendre rendez-vous d'inspection sur autoenchere.ma.
```

- `{{1}}` : `Ford Fiesta 2017`
- `{{2}}` : `82 000`

---

### `paiement_recu` — FR

- **Category :** UTILITY
- **Language :** fr

**Body :**

```
Paiement confirme : {{1}} MAD recus pour la {{2}}. Livraison prevue le {{3}} dans notre centre, suivi complet sur autoenchere.ma.
```

- `{{1}}` : `175 000`
- `{{2}}` : `Hyundai Tucson 2022`
- `{{3}}` : `17 janvier 2026`

---

### `paiement_recu` — AR

- **Category :** UTILITY
- **Language :** ar

**Body :**

```
تم تأكيد الأداء: توصلنا بمبلغ {{1}} درهم مقابل السيارة {{2}}. من المنتظر تسليمها يوم {{3}} في مركزنا، تتبعوا الطلب على موقع autoenchere.ma.
```

- `{{1}}` : `175 000`
- `{{2}}` : `Hyundai Tucson 2022`
- `{{3}}` : `17 يناير 2026`

---

### `rdv_essai` — FR

- **Category :** UTILITY
- **Language :** fr

**Body :**

```
Confirmation : votre essai de la {{1}} est fixe le {{2}}. Pour annuler ou deplacer le rendez-vous, repondez a ce message sur autoenchere.ma.
```

- `{{1}}` : `BMW Serie 3 2020`
- `{{2}}` : `samedi 20 janvier a 15h00`

---

### `rdv_essai` — AR

- **Category :** UTILITY
- **Language :** ar

**Body :**

```
تأكيد موعد: تجربة السيارة {{1}} محددة يوم {{2}}. للإلغاء أو التعديل، ردوا على هذه الرسالة على موقع autoenchere.ma.
```

- `{{1}}` : `BMW Serie 3 2020`
- `{{2}}` : `السبت 20 يناير الساعة 15:00`

---

### `nouveau_modele` — FR

- **Category :** MARKETING
- **Language :** fr

**Body :**

```
Nouveau sur autoenchere.ma : une {{1}} proposee a {{2}} MAD. Decouvrez les photos et caracteristiques completes avant qu'elle ne parte.
Repondez STOP pour ne plus recevoir ces messages.
```

- `{{1}}` : `Mercedes Classe A 2021`
- `{{2}}` : `295 000`

**Buttons :** Quick Reply `STOP` + URL `Voir l'annonce` → `https://autoenchere.ma/annonces`

---

### `nouveau_modele` — AR

- **Category :** MARKETING
- **Language :** ar

**Body :**

```
جديد على موقع autoenchere.ma: سيارة {{1}} معروضة بـ {{2}} درهم. اكتشفوا الصور والمواصفات الكاملة قبل أن يتم بيعها.
أرسلوا STOP لإيقاف هذه الرسائل.
```

- `{{1}}` : `Mercedes Classe A 2021`
- `{{2}}` : `295 000`

---

## 2. Rejetés — version corrigée

### `baisse_prix` — AR *(précédemment REJECTED — ne plus utiliser « ٪ » ni superlatifs)*

- **Category :** MARKETING
- **Language :** ar

**Body :**

```
انخفاض في السعر على موقع autoenchere.ma: السيارة {{1}} التي تتابعونها انتقلت من {{2}} إلى {{3}} درهم. اطلعوا على الإعلان كاملا قبل أن يرتفع السعر.
أرسلوا STOP لإيقاف هذه الرسائل.
```

- `{{1}}` : `Renault Megane 2018`
- `{{2}}` : `135 000`
- `{{3}}` : `119 000`

---

## 3. À créer (inexistants chez Meta)

### `enchere_acces_approuve` — AR *(fr déjà APPROVED)*

- **Category :** UTILITY
- **Language :** ar

**Body :**

```
تم تفعيل الدخول إلى Auto-Enchere. معرفاتكم على autoenchere.ma تعمل من الآن. الجلسة القادمة: {{1}} على الساعة {{2}} - {{3}}.
شكرا لكم.
```

- `{{1}}` : `الاثنين 15 يناير`
- `{{2}}` : `10:00`
- `{{3}}` : `الدار البيضاء Pro`

---

### `message_bienvenue` — FR *(ar déjà APPROVED)*

- **Category :** MARKETING
- **Language :** fr

**Body :**

```
Bienvenue sur NADO {{1}}. Merci pour votre confiance et votre inscription. Vous pouvez des maintenant publier l'annonce de votre voiture d'occasion et toucher des milliers d'acheteurs : https://autoenchere.ma/annonces/creer.
Repondez STOP pour ne plus recevoir ces messages.
```

- `{{1}}` : `Youssef`

**Buttons :** Quick Reply `STOP` + URL `Publier mon annonce` → `https://autoenchere.ma/annonces/creer`

---

### `reprise_estimation` — AR *(seule la version fr existe en DRAFT)*

- **Category :** UTILITY
- **Language :** ar

**Body :**

```
تقدير الاسترجاع: تم تقييم سيارتكم {{1}} بمبلغ {{2}} درهم. العرض صالح لمدة 7 أيام، أجيبوا لتحديد موعد المعاينة على موقع autoenchere.ma.
```

- `{{1}}` : `Ford Fiesta 2017`
- `{{2}}` : `82 000`

---

### `nouvelle_demande_pros` — FR *(le plus urgent — alimente la diffusion Pros)*

- **Category :** MARKETING
- **Language :** fr

**Body :**

```
Nouvelle demande acheteur sur autoenchere.ma : {{1}} a {{2}}. Budget {{3}}, annee {{4}}. Si vous avez ce vehicule, repondez au client directement :
{{5}}
Repondez STOP pour ne plus recevoir ces alertes Pros.
```

- `{{1}}` : `Renault Clio 5`
- `{{2}}` : `Casablanca`
- `{{3}}` : `110 000 - 140 000 MAD`
- `{{4}}` : `2020 - 2022`
- `{{5}}` : `https://autoenchere.ma/demandes/1234`

**Footer :** `NADO — Alertes Pros`
**Buttons :** Quick Reply `STOP`

> Une fois APPROVED, saisir ce nom dans **Admin → Paramètres → Demandes →
> `whatsapp_template_name`** (langue `fr`), puis activer
> `broadcast_whatsapp_enabled`.

---

### `nouvelle_demande_pros` — AR

- **Category :** MARKETING
- **Language :** ar

**Body :**

```
طلب جديد من مشتر على موقع autoenchere.ma: {{1}} في {{2}}. الميزانية {{3}}، السنة {{4}}. إذا كانت لديكم هذه السيارة، تواصلوا مع الزبون مباشرة:
{{5}}
أرسلوا STOP لإيقاف هذه التنبيهات.
```

- `{{1}}` : `Renault Clio 5`
- `{{2}}` : `الدار البيضاء`
- `{{3}}` : `110 000 - 140 000 درهم`
- `{{4}}` : `2020 - 2022`
- `{{5}}` : `https://autoenchere.ma/demandes/1234`

---

### `nouvelle_annonce_pros` — FR *(usage futur — push annonce aux Pros)*

- **Category :** MARKETING
- **Language :** fr

**Body :**

```
Nouvelle annonce a decouvrir sur autoenchere.ma : {{1}} a {{2}} MAD, {{3}} km, {{4}}. Interesse ? Contactez le vendeur directement :
{{5}}
Repondez STOP pour ne plus recevoir ces alertes.
```

- `{{1}}` : `BMW Serie 1 2021`
- `{{2}}` : `215 000`
- `{{3}}` : `45 000`
- `{{4}}` : `Rabat`
- `{{5}}` : `https://autoenchere.ma/annonces/5678`

---

### `nouvelle_annonce_pros` — AR

- **Category :** MARKETING
- **Language :** ar

**Body :**

```
إعلان جديد على موقع autoenchere.ma: {{1}} بسعر {{2}} درهم، {{3}} كلم، {{4}}. للاهتمام، تواصلوا مع البائع مباشرة:
{{5}}
أرسلوا STOP لإيقاف هذه التنبيهات.
```

- `{{1}}` : `BMW Serie 1 2021`
- `{{2}}` : `215 000`
- `{{3}}` : `45 000`
- `{{4}}` : `الرباط`
- `{{5}}` : `https://autoenchere.ma/annonces/5678`

---

### `nouvelle_enchere_pros` — FR *(usage futur — push enchère live aux Pros)*

- **Category :** MARKETING
- **Language :** fr

**Body :**

```
Nouvelle enchere Auto-Enchere sur autoenchere.ma : {{1}} ouvre a {{2}} MAD. Session {{3}}, se cloture {{4}}. Participez en direct depuis votre espace Pro.
{{5}}
Repondez STOP pour ne plus recevoir ces alertes.
```

- `{{1}}` : `Volkswagen Tiguan 2020`
- `{{2}}` : `135 000`
- `{{3}}` : `Casablanca Pro`
- `{{4}}` : `vendredi 19 janvier a 18h00`
- `{{5}}` : `https://autoenchere.ma/nadoautoenchere/42`

---

### `nouvelle_enchere_pros` — AR

- **Category :** MARKETING
- **Language :** ar

**Body :**

```
مزاد Auto-Enchere جديد على موقع autoenchere.ma: {{1}} ينطلق بـ {{2}} درهم. الجلسة {{3}}، تنتهي يوم {{4}}. شاركوا مباشرة من حسابكم Pro.
{{5}}
أرسلوا STOP لإيقاف هذه التنبيهات.
```

- `{{1}}` : `Volkswagen Tiguan 2020`
- `{{2}}` : `135 000`
- `{{3}}` : `الدار البيضاء Pro`
- `{{4}}` : `الجمعة 19 يناير على الساعة 18:00`
- `{{5}}` : `https://autoenchere.ma/nadoautoenchere/42`

---

## 4. Brouillons à supprimer (doublons d'approuvés)

Ces brouillons portent un `name + language` déjà verrouillé à une catégorie
par un template APPROVED. Meta refusera leur soumission → **les supprimer
dans WhatsApp Manager** pour nettoyer la liste :

| Nom | Langue | Pourquoi |
|---|---|---|
| `compte_approuve` | fr, ar | déjà APPROVED |
| `demande_recue` (et `demande_recue_`) | fr, ar | déjà APPROVED |
| `demande_proposition` (et `demande_proposition_`) | fr, ar | déjà APPROVED |
| `enchere_rappel` | fr, ar | déjà APPROVED |
| `enchere_gagnee` | fr, ar | déjà APPROVED sous MARKETING |
| `enchere_acces_approuve` | fr | déjà APPROVED (la version ar reste à créer, voir §3) |
| `verification_legale_resultat` | fr, ar | déjà APPROVED |
| `message_bienvenue` | ar | déjà APPROVED (la version fr reste à créer, voir §3) |
