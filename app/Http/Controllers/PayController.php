<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Payout;
use App\Services\Payroll;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Step 7: who we owe, and who has been paid. */
class PayController extends Controller
{
    public function index(Request $request): View
    {
        $owed = $this->owed();

        return view('pay', [
            'show' => $request->query('show') === 'paid' ? 'paid' : 'owed',
            'owed' => $owed,
            'owedTotal' => (int) $owed->sum('amount'),
            'paidTotal' => (int) Payment::sum('amount_cents'),
            'payments' => Payment::with('creator')->withCount('payouts')->orderByDesc('paid_at')->orderByDesc('id')->paginate(40)->withQueryString(),
        ]);
    }

    public function store(Request $request, Payroll $payroll): RedirectResponse
    {
        $data = $request->validate([
            'payouts' => 'required|array|min:1',
            'payouts.*' => ['required', 'string', 'regex:/^\d+(,\d+)*$/'],
            'reference' => 'required|string|max:80',
        ], [
            'payouts.required' => 'Choose at least one creator.',
            'reference.required' => 'Add the bank reference, so the payment can be found later.',
        ]);

        // Each ticked creator carries the exact payouts that were on screen,
        // so a video approved a second ago is never paid unseen.
        $ids = array_map('intval', explode(',', implode(',', $data['payouts'])));
        $payments = $payroll->markPaid($ids, $data['reference'], $request->user());

        return back()->with('status', money((int) $payments->sum('amount_cents')).' marked as paid to '.$payments->count().' '.str('creator')->plural($payments->count()).'.');
    }

    /** The list to load into the bank. */
    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Creator', 'Email', 'Pay to', 'Videos', 'Amount'], escape: '');
            foreach ($this->owed()->filter(fn ($row) => $row->creator->pay_to) as $row) {
                fputcsv($out, array_map($this->safeCell(...), [
                    $row->creator->name, $row->creator->email, $row->creator->pay_to, $row->videos, number_format($row->amount / 100, 2, '.', ''),
                ]), escape: '');
            }
            fclose($out);
        }, 'creators-to-pay.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    private function owed(): Collection
    {
        return Payout::with('creator')->whereNull('payment_id')->orderBy('owed_at')->get()
            ->groupBy('creator_id')
            ->map(fn (Collection $group) => (object) [
                'creator' => $group->first()->creator,
                'ids' => $group->pluck('id')->implode(','),
                'videos' => $group->count(),
                'amount' => (int) $group->sum('amount_cents'),
                'since' => $group->first()->owed_at,
            ])->values();
    }

    /** Stops a name like "=HYPERLINK(...)" running as a formula in Excel. */
    private function safeCell(string|int $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', (string) $value) ? "'$value" : (string) $value;
    }
}
