# WhatsApp Templates — Copie pour Meta Business Manager

**Pour qui :** l'admin NADO qui saisit les templates dans
Meta Business Manager → WhatsApp Manager → Modèles de messages.

**Comment utiliser ce doc :** pour chaque template, copiez-coller :
- **Name** (exactement, lowercase, snake_case)
- **Category** (UTILITY ou MARKETING — **choisir juste** : Meta refuse un UTILITY
  qui contient du contenu promotionnel, et un MARKETING n'a PAS besoin d'avoir
  reçu une 1re interaction du destinataire)
- **Language** (FR = `fr`, AR = `ar`)
- **Body** (bloc marqué `--- COPIER CI-DESSOUS ---`, strictement sans emoji ajouté)
- **Samples** (Meta exige un exemple concret pour chaque `{{n}}`)
- **Footer** suggéré (aide à l'approbation, surtout en MARKETING)
- **Buttons** suggérés (Quick Reply `STOP` recommandé pour tout MARKETING)

**Règles Meta importantes à respecter :**
1. Un nom + langue = UNE catégorie à vie. Si le template existe déjà APPROVED
   sous une catégorie, on NE peut PAS le re-soumettre dans une autre. Pour
   changer, créer un nouveau nom (ex. `baisse_prix_v2`).
2. Les `{{n}}` doivent être numérotés en ordre : `{{1}}, {{2}}, {{3}}` — pas de saut.
3. Pas de `{{1}}` en tout début ni `{{N}}` en toute fin du body — texte autour.
4. Pas de domaine dans un `{{n}}` (ex. `{{1}}=autoenchere.ma/annonce/123`) — met le
   domaine en dur dans le body ou mieux : utilise un **bouton URL dynamique**.
5. MARKETING sans opt-out → risque de REJECTED. Ajoute soit "Répondez STOP…"
   dans le body, soit un **Quick Reply button** `STOP`.
6. Évite les emojis excessifs (Meta tolère quelques 🚗 ✅ mais pas 5 par ligne).

**Domaine :** on utilise `autoenchere.ma` partout (prod APP_URL).
Les templates déjà APPROVED qui disent `nado.ma` restent valables ; les
remplacer seulement quand ils seront supprimés/expirés.

---

## Table des matières

- [Comptes & onboarding](#comptes--onboarding)
- [Annonces (vendeurs)](#annonces-vendeurs)
- [Demandes acheteurs](#demandes-acheteurs)
- [Enchères](#enchères)
- [Vérifications & documents](#vérifications--documents)
- [Financement & reprise](#financement--reprise)
- [Opérations (paiements, RDV)](#opérations-paiements-rdv)
- [Marketing (promo)](#marketing-promo)
- [**NOUVEAUX — Broadcast Pros (à créer)**](#nouveaux--broadcast-pros-à-créer)

---

## Comptes & onboarding

### `compte_approuve` — FR

- **Category :** UTILITY
- **Language :** fr
- **Statut actuel :** APPROVED (sous MARKETING — ne pas re-soumettre en UTILITY sous ce nom)

**Body (--- COPIER CI-DESSOUS ---):**

```
Bienvenue {{1}}, votre compte autoenchere.ma est actif. Connectez-vous avec vos identifiants pour publier votre premiere annonce.
```

- `{{1}}` sample : `Mohammed`

**Footer suggéré :** `autoenchere.ma — votre marketplace auto au Maroc`
**Buttons :** `URL` → `Se connecter` → `https://autoenchere.ma/login`

---

### `compte_approuve` — AR

- **Category :** UTILITY
- **Language :** ar
- **Statut actuel :** APPROVED

**Body :**

```
مرحبا {{1}}، تم تفعيل حسابكم على موقع autoenchere.ma. سجلوا الدخول بمعرفاتكم المعتادة لنشر إعلانكم الأول.
```

- `{{1}}` sample : `محمد`

**Footer :** `autoenchere.ma`
**Buttons :** `URL` → `تسجيل الدخول` → `https://autoenchere.ma/login`

---

### `message_bienvenue` — FR (à créer)

- **Category :** MARKETING
- **Language :** fr

**Body :**

```
Bienvenue sur NADO {{1}}. Merci pour votre confiance et votre inscription. Vous pouvez des maintenant publier l'annonce de votre voiture d'occasion et toucher des milliers d'acheteurs : https://autoenchere.ma/annonces/creer.
Repondez STOP pour ne plus recevoir ces messages.
```

- `{{1}}` sample : `Youssef`

**Footer :** `autoenchere.ma`
**Buttons :** Quick Reply `STOP` + URL `Publier mon annonce` → `https://autoenchere.ma/annonces/creer`

---

### `message_bienvenue` — AR (APPROVED, extrait partiel fourni)

- **Category :** MARKETING
- **Language :** ar
- **Statut :** APPROVED (version longue déjà validée, la conserver)

**Body (version longue existante) :**

```
مرحبا بيك فـ NADO {{1}}! شكراً بزاف على الثقة ديالك وعلى التسجيل معانا.

تقدر من دابا تدخل للحساب ديالك باش تحط الإعلان ديال طوموبيلتك المستعملة وتوصل لآلاف الشراية المهتمين:
https://autoenchere.ma/annonces/creer

للإيقاف، أجوبوا STOP.
```

- `{{1}}` sample : `يوسف`

---

## Annonces (vendeurs)

### `cartegrise_verifiee` — FR

- **Category :** UTILITY
- **Language :** fr

**Body :**

```
Documents verifies : la carte grise de votre {{1}} a ete validee par notre equipe. L'annonce sera publiee sous 24h sur autoenchere.ma.
```

- `{{1}}` sample : `Dacia Logan 2019`

**Footer :** `autoenchere.ma`
**Buttons :** `URL` → `Voir mon annonce` → `https://autoenchere.ma/mes-annonces`

---

### `cartegrise_verifiee` — AR

- **Category :** UTILITY
- **Language :** ar

**Body :**

```
تم التحقق من الوثائق: صودق على البطاقة الرمادية لسيارتكم {{1}} من طرف فريقنا. سيُنشر الإعلان خلال 24 ساعة على موقع autoenchere.ma.
```

- `{{1}}` sample : `Dacia Logan 2019`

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

### `baisse_prix` — FR

- **Category :** MARKETING
- **Language :** fr

**Body :**

```
Baisse de prix sur autoenchere.ma : la {{1}} suivie passe de {{2}} a {{3}} MAD. Consultez l'annonce complete avant que le prix ne remonte.
Repondez STOP pour ne plus recevoir ces messages.
```

- `{{1}}` : `Renault Megane 2018`
- `{{2}}` : `135 000`
- `{{3}}` : `119 000`

**Buttons :** Quick Reply `STOP` + URL `Voir l'annonce` → `https://autoenchere.ma/annonces`

---

### `baisse_prix` — AR

- **Category :** MARKETING
- **Language :** ar
- **Statut précédent :** REJECTED — version corrigée sans % ni superlatifs

**Body :**

```
انخفاض في السعر على موقع autoenchere.ma: السيارة {{1}} التي تتابعونها انتقلت من {{2}} إلى {{3}} درهم. اطلعوا على الإعلان كاملا قبل أن يرتفع السعر.
أرسلوا STOP لإيقاف هذه الرسائل.
```

- `{{1}}` : `Renault Megane 2018`
- `{{2}}` : `135 000`
- `{{3}}` : `119 000`

---

## Demandes acheteurs

### `demande_recue` — FR

- **Category :** UTILITY
- **Language :** fr
- **Statut :** APPROVED

**Body :**

```
Bonjour {{1}}, nous avons bien recu votre demande de recherche pour {{2}}. Notre equipe vous recontacte des qu'un vehicule correspondant est disponible sur autoenchere.ma.
```

- `{{1}}` : `Ahmed`
- `{{2}}` : `Dacia Duster 2021 Diesel`

---

### `demande_recue` — AR

- **Category :** UTILITY
- **Language :** ar
- **Statut :** APPROVED (name `demande_recue_` avec underscore trainant)

**Body :**

```
مرحبا {{1}}، توصلنا بطلبكم للبحث عن {{2}}. سيتصل بكم فريقنا بمجرد توفر سيارة تناسب طلبكم على موقع autoenchere.ma.
```

- `{{1}}` : `أحمد`
- `{{2}}` : `داسيا دستر 2021`

---

### `demande_proposition` — FR

- **Category :** UTILITY
- **Language :** fr
- **Statut :** APPROVED

**Body :**

```
Bonjour {{1}}, un vendeur vient de proposer un vehicule pour votre demande {{2}} ({{3}}). Consultez l'offre complete dans votre espace autoenchere.ma.
```

- `{{1}}` : `Ahmed`
- `{{2}}` : `Dacia Duster 2021`
- `{{3}}` : `Casablanca`

---

### `demande_proposition` — AR

- **Category :** UTILITY (actuellement APPROVED en MARKETING — nom `demande_proposition_`)
- **Language :** ar

**Body :**

```
مرحبا {{1}}، توصلنا بعرض جديد لسيارة تناسب طلبكم {{2}} ({{3}}). اطلعوا على التفاصيل الكاملة في حسابكم على موقع autoenchere.ma.
```

- `{{1}}` : `أحمد`
- `{{2}}` : `داسيا دستر 2021`
- `{{3}}` : `الدار البيضاء`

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

## Enchères

### `enchere_rappel` — FR

- **Category :** UTILITY
- **Language :** fr
- **Statut :** APPROVED

**Body :**

```
Rappel enchere : la session {{1}} demarre dans une heure avec {{2}} vehicules. Connectez-vous sur autoenchere.ma pour participer en direct.
```

- `{{1}}` : `Casablanca Pro 12/12`
- `{{2}}` : `18`

---

### `enchere_rappel` — AR

- **Category :** UTILITY
- **Language :** ar
- **Statut :** APPROVED

**Body :**

```
تذكير بالمزاد: جلسة {{1}} ستنطلق بعد ساعة وتضم {{2}} سيارة. سجلوا الدخول على موقع autoenchere.ma للمشاركة مباشرة.
```

- `{{1}}` : `الدار البيضاء 12/12`
- `{{2}}` : `18`

---

### `enchere_gagnee` — FR

- **Category :** UTILITY *(actuellement APPROVED en MARKETING — à re-créer sous nouveau nom `enchere_gagnee_v2` si on veut UTILITY)*
- **Language :** fr

**Body :**

```
Felicitations {{3}}, vous avez remporte le {{1}} pour {{2}} MAD. Reglez sous 48h depuis votre espace autoenchere.ma pour finaliser l'achat.
```

- `{{1}}` : `Hyundai Tucson 2022`
- `{{2}}` : `175 000`
- `{{3}}` : `Monsieur Benali`

---

### `enchere_gagnee` — AR

- **Category :** UTILITY
- **Language :** ar

**Body :**

```
مبروك {{3}}، لقد ربحتم السيارة {{1}} بمبلغ {{2}} درهم. يرجى الأداء خلال 48 ساعة من حسابكم على موقع autoenchere.ma لإتمام الشراء.
```

- `{{1}}` : `Hyundai Tucson 2022`
- `{{2}}` : `175 000`
- `{{3}}` : `سيد بنعلي`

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

### `enchere_acces_approuve` — FR

- **Category :** UTILITY
- **Language :** fr
- **Statut :** APPROVED (3 variables : jour, heure, lieu/session)

**Body :**

```
Acces Auto-Enchere active. Vos identifiants autoenchere.ma fonctionnent des maintenant. Prochaine session : {{1}} a {{2}} du {{3}},
Merci.
```

- `{{1}}` : `Lundi 15 janvier`
- `{{2}}` : `10h00`
- `{{3}}` : `Casablanca Pro`

---

### `enchere_acces_approuve` — AR (à créer)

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

## Vérifications & documents

### `verification_legale_resultat` — FR

- **Category :** UTILITY
- **Language :** fr
- **Statut :** APPROVED

**Body :**

```
Bonjour {{1}}, votre demande de verification legale pour le matricule {{2}} a ete traitee par notre equipe. Le resultat complet est disponible dans votre espace autoenchere.ma.
```

- `{{1}}` : `Rachid`
- `{{2}}` : `12345-A-6`

---

### `verification_legale_resultat` — AR

- **Category :** UTILITY
- **Language :** ar
- **Statut :** APPROVED

**Body :**

```
مرحبا {{1}}، تمت معالجة طلبكم للتحقق القانوني للسيارة ذات اللوحة {{2}} من طرف فريقنا. النتيجة الكاملة متوفرة في حسابكم على موقع autoenchere.ma.
```

- `{{1}}` : `رشيد`
- `{{2}}` : `12345-A-6`

---

## Financement & reprise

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

### `reprise_estimation` — AR (à créer)

- **Category :** UTILITY
- **Language :** ar

**Body :**

```
تقدير الاسترجاع: تم تقييم سيارتكم {{1}} بمبلغ {{2}} درهم. العرض صالح لمدة 7 أيام، أجيبوا لتحديد موعد المعاينة على موقع autoenchere.ma.
```

- `{{1}}` : `Ford Fiesta 2017`
- `{{2}}` : `82 000`

---

## Opérations (paiements, RDV)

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

## Marketing (promo)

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

## NOUVEAUX — Broadcast Pros (à créer)

Ces trois templates sont requis par la nouvelle fonctionnalité **Pros WhatsApp**
(Admin → WhatsApp → Pros WhatsApp). Chaque nouvelle demande / annonce / enchère
sera poussée aux numéros du carnet via l'un de ces templates.

Ils sont MARKETING (envoi non sollicité à un pro qui n'a pas forcément écrit en
premier dans les 24h) → inclure un opt-out STOP.

---

### `nouvelle_demande_pros` — FR *(le plus urgent — demande acheteur → Pros)*

- **Category :** MARKETING
- **Language :** fr
- **Statut :** à créer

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

**Footer :** `NADO - Alertes Pros`
**Buttons :** Quick Reply `STOP` + URL `Voir la demande` → `{{5}}` (si Meta autorise)

> **Note :** c'est ce nom exact (`nouvelle_demande_pros`) qu'il faudra saisir dans
> **Admin → Paramètres → Demandes → `demandes.whatsapp_template_name`** une fois approuvé.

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

### `nouvelle_annonce_pros` — FR *(push annonce → Pros, usage futur)*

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

### `nouvelle_enchere_pros` — FR *(push nouvelle enchère live → Pros, usage futur)*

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

## Checklist après approbation Meta

Pour chaque template qui passe de DRAFT → APPROVED :

1. Noter le **name** exact + **langue** (ex. `nouvelle_demande_pros` / `fr`).
2. Pour `nouvelle_demande_pros` → saisir le nom dans
   **Admin → Paramètres → Demandes → `whatsapp_template_name`** + langue
   `whatsapp_template_lang` (ex. `fr`), puis activer
   `broadcast_whatsapp_enabled` et charger la liste des Pros.
3. Pour les autres (annonce / enchère Pros), les câbler plus tard quand on
   créera les hooks côté annonce / enchère.

## Gestion de l'opt-out STOP

Quand un destinataire répond "STOP" (ou équivalent), l'inbound webhook arrive
dans `WhatsAppWebhookController`. Prévoir une logique qui :

- marque `pro_whatsapp_recipients.active = false` si l'expéditeur figure
  dans ce carnet,
- marque un équivalent sur `clients` si c'est un client,
- envoie un ACK de confirmation (optionnel, template UTILITY court).

**Non implémenté pour l'instant** — à faire dès qu'on reçoit le 1er STOP.
