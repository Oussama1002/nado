<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProWhatsappRecipient;
use App\Models\WhatsappBroadcast;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Journal des diffusions sortantes (WhatsApp, Facebook) : vue admin
 * filtrable pour voir qui a reçu quoi et pourquoi un envoi a échoué.
 * Lecture seule.
 */
class BroadcastController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'channel'      => $request->query('channel'),
            'subject_type' => $request->query('subject_type'),
            'status'       => $request->query('status'),
            'phone'        => trim((string) $request->query('phone')),
            'from'         => $request->query('from'),
            'to'           => $request->query('to'),
        ];

        $q = WhatsappBroadcast::query()->with('recipient')->latest();

        if (in_array($filters['channel'], ['whatsapp', 'facebook'], true)) {
            $q->where('channel', $filters['channel']);
        }
        if (in_array($filters['subject_type'], ['demande', 'annonce'], true)) {
            $q->where('subject_type', $filters['subject_type']);
        }
        if (in_array($filters['status'], ['sent', 'failed', 'skipped'], true)) {
            $q->where('status', $filters['status']);
        }
        if ($filters['phone'] !== '') {
            $q->where('recipient_phone', 'like', '%' . $filters['phone'] . '%');
        }
        if ($filters['from']) {
            $q->whereDate('created_at', '>=', $filters['from']);
        }
        if ($filters['to']) {
            $q->whereDate('created_at', '<=', $filters['to']);
        }

        $broadcasts = $q->paginate(50)->withQueryString();

        // Compteurs 7 derniers jours (pour les tuiles en haut).
        $since = now()->subDays(7);
        $counts = WhatsappBroadcast::query()
            ->where('created_at', '>=', $since)
            ->select('channel', 'status', DB::raw('COUNT(*) as c'))
            ->groupBy('channel', 'status')
            ->get();

        $stats = [
            'wa_sent'    => (int) $counts->firstWhere(fn ($r) => $r->channel === 'whatsapp' && $r->status === 'sent')?->c,
            'wa_failed'  => (int) $counts->firstWhere(fn ($r) => $r->channel === 'whatsapp' && $r->status === 'failed')?->c,
            'fb_sent'    => (int) $counts->firstWhere(fn ($r) => $r->channel === 'facebook' && $r->status === 'sent')?->c,
            'fb_failed'  => (int) $counts->firstWhere(fn ($r) => $r->channel === 'facebook' && $r->status === 'failed')?->c,
            'pros_total' => ProWhatsappRecipient::active()->count(),
        ];

        return view('admin.broadcasts.index', compact('broadcasts', 'filters', 'stats'));
    }
}
