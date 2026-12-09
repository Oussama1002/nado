<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProWhatsappRecipient;
use Illuminate\Http\Request;

/**
 * Carnet des numéros WhatsApp "Pros" destinataires de la diffusion
 * automatique des nouvelles demandes acheteurs (template Meta approuvé,
 * canal-par-canal, best-effort).
 */
class ProWhatsappRecipientController extends Controller
{
    public function index()
    {
        $recipients = ProWhatsappRecipient::orderByDesc('active')
            ->orderBy('name')
            ->paginate(50);

        return view('admin.demandes.pros.index', compact('recipients'));
    }

    public function create()
    {
        return view('admin.demandes.pros.form', [
            'recipient' => new ProWhatsappRecipient(['active' => true]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatePayload($request);
        ProWhatsappRecipient::create($data);
        return redirect()->route('admin.demandes.pros.index')
            ->with('success', 'Pro ajouté à la liste de diffusion.');
    }

    public function edit(ProWhatsappRecipient $pro)
    {
        return view('admin.demandes.pros.form', ['recipient' => $pro]);
    }

    public function update(Request $request, ProWhatsappRecipient $pro)
    {
        $data = $this->validatePayload($request, $pro->id);
        $pro->update($data);
        return redirect()->route('admin.demandes.pros.index')
            ->with('success', 'Pro mis à jour.');
    }

    public function destroy(ProWhatsappRecipient $pro)
    {
        $pro->delete();
        return back()->with('success', 'Pro supprimé.');
    }

    public function toggle(ProWhatsappRecipient $pro)
    {
        $pro->active = ! $pro->active;
        $pro->save();
        return back()->with('success', $pro->active ? 'Pro activé.' : 'Pro désactivé.');
    }

    private function validatePayload(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name'      => ['nullable', 'string', 'max:160'],
            'phone'     => [
                'required', 'string', 'max:32',
                'regex:/^(?:\+?212|0)[\s\-]?[5-7]\d{8}$/',
                $ignoreId
                    ? "unique:pro_whatsapp_recipients,phone,{$ignoreId}"
                    : 'unique:pro_whatsapp_recipients,phone',
            ],
            'city'      => ['nullable', 'string', 'max:120'],
            'specialty' => ['nullable', 'string', 'max:160'],
            'notes'     => ['nullable', 'string', 'max:2000'],
            'active'    => ['nullable'],
        ]);

        // Normalise au format international +212XXXXXXXXX.
        $digits = preg_replace('/\D+/', '', $data['phone']);
        if (str_starts_with($digits, '0')) {
            $digits = '212' . substr($digits, 1);
        } elseif (! str_starts_with($digits, '212')) {
            $digits = '212' . ltrim($digits, '2');
        }
        $data['phone']  = '+' . $digits;
        $data['active'] = $request->has('active') ? 1 : 0;

        return $data;
    }
}
