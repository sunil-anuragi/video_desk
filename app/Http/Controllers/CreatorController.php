<?php

namespace App\Http\Controllers;

use App\Models\Creator;
use App\Models\Payout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CreatorController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $creators = Creator::query()
            ->withCount([
                'videos',
                'videos as ranked_count' => fn ($query) => $query->whereNotNull('rank'),
                'videos as top_count' => fn ($query) => $query->where('is_top', true),
                'videos as yes_count' => fn ($query) => $query->where('decision', 'yes'),
            ])
            ->withSum(['payouts as owed_cents' => fn ($query) => $query->whereNull('payment_id')], 'amount_cents')
            ->withSum('payments as paid_cents', 'amount_cents')
            ->when($q !== '', fn ($query) => $query->whereLike('name', "%$q%"))
            ->orderByDesc('top_count')->orderBy('name')
            ->paginate(40)->withQueryString();

        return view('creators.index', ['creators' => $creators, 'q' => $q]);
    }

    public function show(Creator $creator): View
    {
        return view('creators.show', [
            'creator' => $creator,
            'videos' => $creator->videos()->with('payout')->orderByDesc('received_at')->limit(50)->get(),
            'owed' => (int) Payout::where('creator_id', $creator->id)->whereNull('payment_id')->sum('amount_cents'),
            'payments' => $creator->payments()->withCount('payouts')->orderByDesc('paid_at')->get(),
        ]);
    }

    public function update(Request $request, Creator $creator): RedirectResponse
    {
        $data = $request->validate([
            'pay_to' => 'nullable|string|max:120',
            'fee' => 'required|numeric|min:1|max:100000',
        ]);

        $creator->update(['pay_to' => $data['pay_to'] ?? null, 'fee_cents' => (int) round($data['fee'] * 100)]);

        return back()->with('status', 'Saved. A new fee applies to future selections only.');
    }
}
