<div>
    <h1 style="margin-top: 0; font-size: 1.5rem;">Fees &amp; Invoices</h1>

    @if($hasOverdue)
        <div class="alert-danger">
            <strong>Overdue Notice:</strong> You have one or more overdue fee invoices. Please settle your balance promptly.
        </div>
    @endif

    @if($invoices->isEmpty() || $totalBalanceKobo === 0)
        <div class="card empty">
            <h3 style="margin-top: 0;">No fees due 🎉</h3>
            <p>All term invoices for {{ $child?->full_name }} are settled.</p>
        </div>
    @endif

    @if($invoices->isNotEmpty())
        <div class="card" style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Invoice No</th>
                        <th>Term</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($invoices as $inv)
                        <tr>
                            <td style="font-family: monospace;">{{ $inv->invoice_no }}</td>
                            <td>{{ $inv->term?->name }}</td>
                            <td>{{ \App\Modules\Finance\Services\FeeService::formatKobo((int) $inv->total_kobo) }}</td>
                            <td>{{ \App\Modules\Finance\Services\FeeService::formatKobo((int) $inv->paid_kobo) }}</td>
                            <td style="font-weight: 700; color: {{ $inv->balance_kobo > 0 ? '#dc2626' : '#16a34a' }};">
                                {{ \App\Modules\Finance\Services\FeeService::formatKobo((int) $inv->balance_kobo) }}
                            </td>
                            <td>
                                <span class="badge {{ match($inv->status) { 'paid' => 'badge-success', 'overdue' => 'badge-danger', 'partial' => 'badge-warning', default => 'badge-info' } }}">
                                    {{ ucfirst($inv->status) }}
                                </span>
                            </td>
                            <td>
                                @if($inv->balance_kobo > 0)
                                    @if($isParent)
                                        <form method="POST" action="{{ route('portal.fees.pay') }}" style="display: inline;">
                                            @csrf
                                            <input type="hidden" name="invoice_id" value="{{ $inv->id }}">
                                            <button type="submit" class="btn btn-gold">Pay Now</button>
                                        </form>
                                    @else
                                        <span class="badge badge-gray">Contact Parent</span>
                                    @endif
                                @endif

                                @if($inv->payments->isNotEmpty())
                                    <a href="{{ route('portal.receipts.download', $inv->payments->first()->id) }}" class="btn btn-outline">
                                        Download Receipt
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
