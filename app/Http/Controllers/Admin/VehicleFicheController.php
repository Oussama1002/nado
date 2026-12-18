<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Annonces;
use App\Models\VehicleExpense;
use App\Models\VehicleInspection;
use App\Models\WhatsappBroadcast;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VehicleFicheController extends Controller
{
    /**
     * L'accès au module Stock DMS est gardé par la permission admin "dms".
     * Un utilisateur sans cette permission (même s'il a "annonces") reçoit un
     * 403 sur toutes les actions de ce contrôleur — fiche, deal, PV, dépenses,
     * documents et stock.
     */
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (! admin_can('dms')) {
                abort(403, 'Vous n\'avez pas accès au Stock DMS.');
            }
            return $next($request);
        });
    }

    /**
     * Les canaux de vente disponibles (clé → libellé).
     */
    public const SALE_CHANNELS = [
        'salle_de_vente' => 'Salle de vente',
        'en_ligne'       => 'En ligne',
        'telephonique'   => 'Téléphonique',
        'auto_enchere'   => 'Auto-Enchère',
        'autre'          => 'Autre',
    ];

    public const DEAL_STATUSES = [
        'en_stock' => 'En stock',
        'reserve'  => 'Réservé',
        'vendu'    => 'Vendu',
    ];

    public const ACQUISITION_TYPES = [
        'depot_vente'    => 'Dépôt-vente',
        'achat_revente'  => 'Achat-revente',
        'mandat'         => 'Mandat',
    ];

    /* -------------------------------------------------------------------
     | Stock DMS — liste consolidée de toutes les annonces (vue sidebar)
     |-------------------------------------------------------------------*/
    public function stockIndex(Request $request)
    {
        $status = $request->query('status'); // en_stock | reserve | vendu | null (tous)

        $q = Annonces::query()->orderBy('id', 'desc');
        if (in_array($status, array_keys(self::DEAL_STATUSES), true)) {
            $q->where('deal_status', $status);
        }

        $ads = $q->paginate(30)->withQueryString();

        // Compteurs rapides par statut (pour les tuiles en haut)
        $counts = [
            'total'   => Annonces::count(),
            'en_stock'=> Annonces::where('deal_status', 'en_stock')->count(),
            'reserve' => Annonces::where('deal_status', 'reserve')->count(),
            'vendu'   => Annonces::where('deal_status', 'vendu')->count(),
        ];

        return view('admin.ads.stock', [
            'ads'          => $ads,
            'counts'       => $counts,
            'filterStatus' => $status,
            'dealStatuses' => self::DEAL_STATUSES,
        ]);
    }

    /* -------------------------------------------------------------------
     | Fiche véhicule — vue consolidée
     |-------------------------------------------------------------------*/
    public function show($id)
    {
        $ad = Annonces::findOrFail($id);
        $inspections = VehicleInspection::where('annonce_id', $ad->id)
            ->orderBy('inspected_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();
        $expenses = VehicleExpense::where('annonce_id', $ad->id)
            ->orderBy('happened_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $totalExpenses = $expenses->sum('amount');
        $profit = ($ad->sale_price !== null && $ad->purchase_price !== null)
            ? ((float) $ad->sale_price - (float) $ad->purchase_price - (float) $totalExpenses)
            : null;

        $daysInStock = null;
        if ($ad->entry_date) {
            $endDate = $ad->sale_date ?? now();
            $daysInStock = (int) $ad->entry_date->diffInDays($endDate);
        }

        return view('admin.ads.fiche', [
            'ad' => $ad,
            'inspections' => $inspections,
            'expenses'      => $expenses,
            'totalExpenses' => $totalExpenses,
            'profit'        => $profit,
            'daysInStock'   => $daysInStock,
            'saleChannels'  => self::SALE_CHANNELS,
            'dealStatuses'  => self::DEAL_STATUSES,
            'acquisitionTypes' => self::ACQUISITION_TYPES,
        ]);
    }

    /* -------------------------------------------------------------------
     | Deal (achat/vente/acheteur/statut) — update inline
     |-------------------------------------------------------------------*/
    public function updateDeal(Request $request, $id)
    {
        $ad = Annonces::findOrFail($id);

        $data = $request->validate([
            'acquisition_type' => 'nullable|string|in:' . implode(',', array_keys(self::ACQUISITION_TYPES)),
            'purchase_price'   => 'nullable|numeric|min:0|max:99999999',
            'sale_price'       => 'nullable|numeric|min:0|max:99999999',
            'entry_date'       => 'nullable|date',
            'sale_date'        => 'nullable|date',
            'sale_channel'     => 'nullable|string|in:' . implode(',', array_keys(self::SALE_CHANNELS)),
            'deal_status'      => 'nullable|string|in:' . implode(',', array_keys(self::DEAL_STATUSES)),
            'buyer_name'       => 'nullable|string|max:160',
            'buyer_phone'      => 'nullable|string|max:40',
            'buyer_email'      => 'nullable|email|max:160',
            'buyer_cin'        => 'nullable|string|max:40',
            'buyer_address'    => 'nullable|string|max:255',
            'deal_notes'       => 'nullable|string|max:5000',
        ]);

        $ad->fill($data);
        $ad->save();

        return redirect()
            ->route('admin.annonces.fiche', $ad->id)
            ->with('success', 'Fiche véhicule mise à jour.');
    }

    /* -------------------------------------------------------------------
     | PV de réception
     |-------------------------------------------------------------------*/
    public function createInspection($id)
    {
        $ad = Annonces::findOrFail($id);

        return view('admin.ads.pv.create', [
            'ad' => $ad,
            'categories' => VehicleInspection::CATEGORIES,
        ]);
    }

    public function storeInspection(Request $request, $id)
    {
        $ad = Annonces::findOrFail($id);

        $validated = $request->validate([
            'inspector_name' => 'required|string|max:120',
            'inspected_at'   => 'nullable|date',
            'notes_general'  => 'nullable|string|max:2000',
            'category'       => 'nullable|array',
            'photos_generales.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:6144',
        ]);

        $generalPaths = [];
        if ($request->hasFile('photos_generales')) {
            foreach (array_slice($request->file('photos_generales'), 0, 3) as $file) {
                if ($file && $file->isValid()) {
                    $generalPaths[] = $file->store('inspections/' . $ad->id, 'public');
                }
            }
        }

        $cats = [];
        $anomaliesCount = 0;
        foreach (array_keys(VehicleInspection::CATEGORIES) as $key) {
            $data = $request->input("category.$key", []);
            $status = in_array(($data['status'] ?? 'ok'), ['ok', 'anomalie'], true)
                ? ($data['status'] ?? 'ok')
                : 'ok';
            $notes = isset($data['notes']) ? trim((string) $data['notes']) : null;

            $catPhotos = [];
            $uploaded = $request->file("category_photos.$key", []);
            if (is_array($uploaded)) {
                foreach (array_slice($uploaded, 0, 2) as $file) {
                    if ($file && $file->isValid()) {
                        $catPhotos[] = $file->store('inspections/' . $ad->id, 'public');
                    }
                }
            }

            if ($status === 'anomalie') {
                $anomaliesCount++;
            }

            $cats[$key] = [
                'status' => $status,
                'notes'  => $notes ?: null,
                'photos' => $catPhotos,
            ];
        }

        VehicleInspection::create([
            'annonce_id'      => $ad->id,
            'admin_id'        => Auth::guard('admin')->id(),
            'inspector_name'  => $validated['inspector_name'],
            'inspected_at'    => $validated['inspected_at'] ?? now(),
            'categories'      => $cats,
            'photos_generales' => $generalPaths,
            'notes_general'   => $validated['notes_general'] ?? null,
            'anomalies_count' => $anomaliesCount,
        ]);

        return redirect()
            ->route('admin.annonces.fiche', $ad->id)
            ->with('success', 'PV de réception enregistré.');
    }

    public function destroyInspection($id, $pvId)
    {
        $ad = Annonces::findOrFail($id);
        $pv = VehicleInspection::where('annonce_id', $ad->id)
            ->where('id', $pvId)
            ->firstOrFail();
        $pv->delete();

        return redirect()
            ->route('admin.annonces.fiche', $ad->id)
            ->with('success', 'PV supprimé.');
    }

    /**
     * Rapport imprimable d'un PV (HTML autonome prêt à imprimer en PDF
     * via le navigateur). Montre toutes les catégories, photos et notes
     * d'un PV donné, avec en-tête NADO et bloc signatures.
     */
    public function showInspectionReport($id, $pvId)
    {
        $ad = Annonces::findOrFail($id);
        $pv = VehicleInspection::where('annonce_id', $ad->id)
            ->where('id', $pvId)
            ->firstOrFail();

        $docNumber = 'PV-' . str_pad((string) $ad->id, 5, '0', STR_PAD_LEFT)
                     . '-' . str_pad((string) $pv->id, 4, '0', STR_PAD_LEFT);

        return view('admin.ads.docs.pv_rapport', [
            'ad'        => $ad,
            'pv'        => $pv,
            'docTitle'  => 'Rapport PV de réception',
            'docNumber' => $docNumber,
            'issuedAt'  => now(),
            'categories' => VehicleInspection::CATEGORIES,
        ]);
    }

    /**
     * Envoie le résumé d'un PV de réception au destinataire indiqué, via un
     * template WhatsApp pré-approuvé. Les paramètres du template (nom + langue)
     * sont lus dans les settings `whatsapp.template_pv_name` /
     * `whatsapp.template_pv_lang`, pour ne pas hardcoder un nom qui dépendrait
     * du statut d'approbation Meta. Si le template n'est pas configuré,
     * la requête est refusée proprement avec un message explicite — rien ne
     * part côté API, rien ne casse l'UX.
     *
     * Chaque envoi (succès ou échec) est tracé dans `whatsapp_broadcasts`
     * pour que le tableau Diffusions admin l'affiche.
     */
    public function sendInspectionWhatsapp(Request $request, $id, $pvId, WhatsAppService $wa)
    {
        $ad = Annonces::findOrFail($id);
        $pv = VehicleInspection::where('annonce_id', $ad->id)
            ->where('id', $pvId)
            ->firstOrFail();

        $data = $request->validate([
            'phone' => 'required|string|max:40',
        ]);

        $templateName = (string) settings('whatsapp.template_pv_name', '');
        $templateLang = (string) settings('whatsapp.template_pv_lang', 'fr') ?: 'fr';

        if ($templateName === '') {
            return back()->with('error', 'Template WhatsApp non configuré (admin > Settings > WhatsApp > « Template PV de réception »). Impossible d\'envoyer.');
        }

        // Variables à injecter dans le template (ordre = {{1}}, {{2}}, {{3}}).
        $vehicle = trim((optional($ad->brand)->name ?? $ad->mark) . ' '
                     . (optional($ad->modeleRelation)->name ?? $ad->modele)
                     . ($ad->year ? ' ' . $ad->year : '')) ?: ('Véhicule #' . $ad->id);

        $dateStr = optional($pv->inspected_at)->format('d/m/Y')
                   ?? $pv->created_at->format('d/m/Y');

        $summary = $pv->anomalies_count > 0
            ? ($pv->anomalies_count . ' anomalie' . ($pv->anomalies_count > 1 ? 's' : '') . ' constatée' . ($pv->anomalies_count > 1 ? 's' : ''))
            : 'Aucune anomalie, tout est conforme';

        $result = $wa->sendTemplate(
            $data['phone'],
            $templateName,
            $templateLang,
            [$vehicle, $dateStr, $summary]
        );

        WhatsappBroadcast::record([
            'channel'         => 'whatsapp',
            'subject_type'    => 'annonce',
            'subject_id'      => $ad->id,
            'recipient_phone' => $data['phone'],
            'template_name'   => $templateName,
            'status'          => ($result['ok'] ?? false) ? 'sent' : 'failed',
            'error_code'      => isset($result['ok']) && ! $result['ok'] ? ($result['code'] ?? null) : null,
            'error_text'      => isset($result['ok']) && ! $result['ok'] ? ($result['error'] ?? null) : null,
        ]);

        if (! ($result['ok'] ?? false)) {
            return back()->with('error', 'Envoi WhatsApp échoué : ' . ($result['error'] ?? 'erreur inconnue'));
        }

        return back()->with('success', 'PV envoyé par WhatsApp à ' . $data['phone'] . '.');
    }

    /* -------------------------------------------------------------------
     | Dépenses
     |-------------------------------------------------------------------*/
    public function storeExpense(Request $request, $id)
    {
        $ad = Annonces::findOrFail($id);

        $data = $request->validate([
            'label'  => 'required|string|max:160',
            'amount' => 'required|numeric|min:0|max:9999999',
            'happened_at' => 'nullable|date',
            'notes'  => 'nullable|string|max:1000',
        ]);

        VehicleExpense::create([
            'annonce_id'  => $ad->id,
            'admin_id'    => Auth::guard('admin')->id(),
            'label'       => $data['label'],
            'amount'      => $data['amount'],
            'happened_at' => $data['happened_at'] ?? now()->toDateString(),
            'notes'       => $data['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.annonces.fiche', $ad->id)
            ->with('success', 'Dépense ajoutée.');
    }

    public function destroyExpense($id, $expenseId)
    {
        $ad = Annonces::findOrFail($id);
        $ex = VehicleExpense::where('annonce_id', $ad->id)
            ->where('id', $expenseId)
            ->firstOrFail();
        $ex->delete();

        return redirect()
            ->route('admin.annonces.fiche', $ad->id)
            ->with('success', 'Dépense supprimée.');
    }

    /* -------------------------------------------------------------------
     | Documents imprimables (Proforma / Facture / Bon réservation / Bon livraison)
     |
     | Chaque route renvoie une page HTML autonome prête à être imprimée
     | ou sauvegardée en PDF via le navigateur (Ctrl+P → Enregistrer en PDF).
     | On évite ainsi une lib PDF supplémentaire sur un serveur sans composer.
     |-------------------------------------------------------------------*/
    public function document($id, $type)
    {
        $ad = Annonces::findOrFail($id);

        $allowed = ['proforma', 'facture', 'bon-reservation', 'bon-livraison'];
        if (!in_array($type, $allowed, true)) {
            abort(404);
        }

        $totalExpenses = VehicleExpense::where('annonce_id', $ad->id)->sum('amount');

        $meta = [
            'proforma'        => ['title' => 'Facture Proforma',   'ref' => 'PRO'],
            'facture'         => ['title' => 'Facture',            'ref' => 'FAC'],
            'bon-reservation' => ['title' => 'Bon de Réservation', 'ref' => 'BRS'],
            'bon-livraison'   => ['title' => 'Bon de Livraison',   'ref' => 'BLV'],
        ];

        $number = $meta[$type]['ref'] . '-' . str_pad((string) $ad->id, 5, '0', STR_PAD_LEFT);

        return view('admin.ads.docs.' . $type, [
            'ad'       => $ad,
            'totalExpenses' => $totalExpenses,
            'docTitle' => $meta[$type]['title'],
            'docRef'   => $meta[$type]['ref'],
            'docNumber' => $number,
            'issuedAt' => now(),
        ]);
    }
}
