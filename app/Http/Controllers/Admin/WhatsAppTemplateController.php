<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppTemplateDraft;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WhatsAppTemplateController extends Controller
{
    private const CATEGORIES = ['AUTHENTICATION', 'UTILITY', 'MARKETING'];

    /**
     * GET /admin/whatsapp/templates — fusionne les brouillons locaux
     * (statut DRAFT) et les templates Meta (APPROVED / PENDING / REJECTED).
     */
    public function index(WhatsAppService $whatsapp)
    {
        $result = $whatsapp->listTemplates(200);
        $drafts = WhatsAppTemplateDraft::orderBy('name')->orderBy('language')->get();

        return view('admin.whatsapp.templates.index', [
            'ok'        => $result['ok'],
            'templates' => $result['templates'],
            'error'     => $result['error'],
            'drafts'    => $drafts,
        ]);
    }

    /** GET /admin/whatsapp/templates/create — formulaire nouveau brouillon. */
    public function create()
    {
        return view('admin.whatsapp.templates.create', [
            'categories' => self::CATEGORIES,
            'draft'      => null,
        ]);
    }

    /** GET /admin/whatsapp/templates/drafts/{draft}/edit — édite un brouillon existant. */
    public function editDraft(WhatsAppTemplateDraft $draft)
    {
        return view('admin.whatsapp.templates.create', [
            'categories' => self::CATEGORIES,
            'draft'      => $draft,
        ]);
    }

    /** PUT /admin/whatsapp/templates/drafts/{draft} — enregistre les modifications d'un brouillon. */
    public function updateDraft(Request $request, WhatsAppTemplateDraft $draft)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:120', 'regex:/^[a-z0-9_]+$/'],
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'language' => ['required', 'string', 'max:10'],
            'body'     => [$request->input('category') === 'AUTHENTICATION' ? 'nullable' : 'required', 'string', 'max:1024'],
            'footer'   => ['nullable', 'string', 'max:60'],
        ], [
            'name.regex' => 'Le nom doit être en minuscules, chiffres, underscores (ex. order_confirmation).',
        ]);

        // (name, language) doit rester unique dans la table des brouillons.
        $clash = WhatsAppTemplateDraft::where('name', $data['name'])
            ->where('language', $data['language'])
            ->where('id', '!=', $draft->id)
            ->exists();
        if ($clash) {
            return back()->withInput()->with('error',
                'Un autre brouillon avec ce nom et cette langue existe déjà.');
        }

        $draft->update([
            'name'     => $data['name'],
            'category' => $data['category'],
            'language' => $data['language'],
            'body'     => $data['body'] ?? '',
            'footer'   => $data['footer'] ?: null,
        ]);

        return redirect()->route('admin.whatsapp.templates.index')
            ->with('success', 'Brouillon « ' . $draft->name . ' · ' . $draft->language . ' » mis à jour.');
    }

    /**
     * POST /admin/whatsapp/templates — enregistre le template en BROUILLON
     * local. Il n'est pas envoyé à Meta avant un clic explicite sur
     * "Soumettre à Meta" dans la liste.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:120', 'regex:/^[a-z0-9_]+$/'],
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'language' => ['required', 'string', 'max:10'],
            'body'     => [$request->input('category') === 'AUTHENTICATION' ? 'nullable' : 'required', 'string', 'max:1024'],
            'footer'   => ['nullable', 'string', 'max:60'],
        ], [
            'name.regex' => 'Le nom doit être en minuscules, chiffres, underscores (ex. order_confirmation).',
        ]);

        WhatsAppTemplateDraft::updateOrCreate(
            ['name' => $data['name'], 'language' => $data['language']],
            [
                'category' => $data['category'],
                'body'     => $data['body'] ?? '',
                'footer'   => $data['footer'] ?: null,
            ]
        );

        return redirect()->route('admin.whatsapp.templates.index')
            ->with('success', 'Brouillon « ' . $data['name'] . ' · ' . $data['language'] . ' » enregistré. Cliquez sur « Soumettre à Meta » dans la liste quand vous serez prêt.');
    }

    /**
     * POST /admin/whatsapp/templates/drafts/{draft}/submit — pousse le
     * brouillon vers Meta ; en cas de succès, supprime la ligne locale
     * pour que Meta devienne la source de vérité.
     */
    public function submit(WhatsAppTemplateDraft $draft, WhatsAppService $whatsapp)
    {
        $result = $whatsapp->createTemplate([
            'name'     => $draft->name,
            'category' => $draft->category,
            'language' => $draft->language,
            'body'     => $draft->body,
            'footer'   => $draft->footer,
        ]);

        if (! $result['ok']) {
            return back()->with('error', 'Soumission à Meta refusée : ' . ($result['error'] ?? 'erreur inconnue'));
        }

        $name = $draft->name;
        $lang = $draft->language;
        $draft->delete();

        return back()->with('success', 'Brouillon « ' . $name . ' · ' . $lang . ' » soumis à Meta (statut : ' . ($result['status'] ?? 'PENDING') . ').');
    }

    /** DELETE /admin/whatsapp/templates/drafts/{draft} — supprime un brouillon local. */
    public function destroyDraft(WhatsAppTemplateDraft $draft)
    {
        $label = $draft->name . ' · ' . $draft->language;
        $draft->delete();
        return back()->with('success', 'Brouillon « ' . $label . ' » supprimé.');
    }

    /** DELETE /admin/whatsapp/templates/{name} — supprime côté Meta. */
    public function destroy(string $name, WhatsAppService $whatsapp)
    {
        $result = $whatsapp->deleteTemplate($name);

        if (! $result['ok']) {
            return back()->with('error', 'Suppression échouée : ' . ($result['error'] ?? 'erreur inconnue'));
        }

        return back()->with('success', 'Template « ' . $name . ' » supprimé sur Meta.');
    }

    /**
     * Catalogue des templates déclenchés AUTOMATIQUEMENT par l'app
     * (pas via l'inbox). On s'en sert pour le diagnostic admin.
     */
    public const PROACTIVE_TEMPLATES = [
        'otp_verification' => [
            'label'     => 'OTP de connexion (otp_verification)',
            'used_by'   => 'Auth client — envoi du code WhatsApp à la connexion',
            'variables' => ['code OTP (ex. 123456)'],
            'sample'    => ['123456'],
        ],
        'demande_recue' => [
            'label'     => 'Accusé réception demande (demande_recue)',
            'used_by'   => 'Forum des demandes — confirmation au demandeur après soumission',
            'variables' => ['Prénom du demandeur', 'Marque + modèle'],
            'sample'    => ['Oussama', 'Peugeot 208'],
        ],
        'demande_proposition' => [
            'label'     => 'Proposition reçue (demande_proposition)',
            'used_by'   => 'Admin notifie des vendeurs qui ont une voiture correspondant à la demande',
            'variables' => ['Prénom du vendeur', 'Marque + modèle recherché'],
            'sample'    => ['Hicham', 'Hyundai i20'],
        ],
        'verification_legale_resultat' => [
            'label'     => 'Vérification légale terminée (verification_legale_resultat)',
            'used_by'   => 'Situation légale — notifie le vendeur quand l\'admin clôt le dossier',
            'variables' => ['Prénom', 'Matricule complet'],
            'sample'    => ['Amal', '71134-H-6'],
        ],
    ];

    /**
     * GET /admin/whatsapp/templates/diagnostics — page de test des
     * notifications WhatsApp proactives.
     */
    public function diagnostics(WhatsAppService $whatsapp)
    {
        // On enrichit avec le status Meta (APPROVED/PENDING/REJECTED)
        // quand on arrive à le lire, pour que l'admin voie d'un coup
        // d'œil quelles notifs sont prêtes à partir.
        $metaStatus = [];
        $list = $whatsapp->listTemplates(200);
        if ($list['ok']) {
            foreach ($list['templates'] as $t) {
                $metaStatus[$t['name']][$t['language'] ?? 'fr'] = $t['status'] ?? '—';
            }
        }

        return view('admin.whatsapp.templates.diagnostics', [
            'templates'  => self::PROACTIVE_TEMPLATES,
            'metaStatus' => $metaStatus,
            'metaOk'     => $list['ok'],
            'metaError'  => $list['error'] ?? null,
            'lastResult' => session('wa_test_result'),
        ]);
    }

    /**
     * POST /admin/whatsapp/templates/diagnostics — envoie un template
     * de test au numéro fourni, renvoie le résultat Meta dans un flash.
     */
    public function runDiagnostic(Request $request, WhatsAppService $whatsapp)
    {
        $data = $request->validate([
            'template'    => ['required', Rule::in(array_keys(self::PROACTIVE_TEMPLATES))],
            'phone'       => ['required', 'string', 'max:32'],
            'language'    => ['required', Rule::in(['fr', 'ar', 'en'])],
            'variables'   => ['nullable', 'array'],
            'variables.*' => ['nullable', 'string', 'max:500'],
        ]);

        $variables = array_values($data['variables'] ?? []);
        $variables = array_map(fn ($v) => (string) ($v ?? ''), $variables);

        $result = $whatsapp->sendTemplate($data['phone'], $data['template'], $data['language'], $variables);

        return redirect()->route('admin.whatsapp.templates.diagnostics')
            ->with('wa_test_result', [
                'ok'       => $result['ok'],
                'wamid'    => $result['wamid'] ?? null,
                'error'    => $result['error'] ?? null,
                'phone'    => $data['phone'],
                'template' => $data['template'],
                'language' => $data['language'],
                'sent_at'  => now()->format('d/m/Y H:i:s'),
            ]);
    }
}
