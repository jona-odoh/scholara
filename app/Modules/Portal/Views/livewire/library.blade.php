@php
    use App\Modules\Finance\Services\FeeService;
@endphp
<div>
    <h1 style="margin-top: 0; font-size: 1.5rem;">School Library</h1>
    <p style="color: #64748b; margin-top: -0.4rem;">Browse available books and track your active loans &amp; due dates.</p>

    <div class="card">
        <h3 style="margin-top: 0;">My Loans {{ $child ? '— '.$child->full_name : '' }}</h3>
        @if($loans->isEmpty())
            <div class="empty">No books borrowed yet.</div>
        @else
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Book</th>
                            <th>Borrowed</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Fine</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($loans as $loan)
                            <tr>
                                <td style="font-weight: 600; color: #1A1B4B;">{{ $loan->book?->title ?? 'Book' }}</td>
                                <td>{{ $loan->borrowed_at?->format('M d, Y') }}</td>
                                <td>{{ $loan->due_date?->format('M d, Y') }}</td>
                                <td>
                                    @php
                                        $badge = match ($loan->status) {
                                            'returned' => 'badge-success',
                                            'overdue' => 'badge-danger',
                                            'lost' => 'badge-gray',
                                            default => 'badge-info',
                                        };
                                    @endphp
                                    <span class="badge {{ $badge }}">{{ ucfirst($loan->status) }}</span>
                                </td>
                                <td>
                                    @if($loan->fine_kobo > 0)
                                        {{ FeeService::formatKobo($loan->fine_kobo) }}
                                        @if($loan->fine_paid)
                                            <span class="badge badge-success">Paid</span>
                                        @else
                                            <span class="badge badge-warning">Unpaid</span>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <h3 style="margin-top: 0;">Catalogue</h3>
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 1rem;">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search by title, author, or ISBN..."
                style="flex: 1; min-width: 220px; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;"
            >
            <select
                wire:model.live="category"
                style="padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem;"
            >
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>
        </div>

        @if($books->isEmpty())
            <div class="empty">No books match your search.</div>
        @else
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Category</th>
                            <th>Shelf</th>
                            <th>Availability</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($books as $book)
                            <tr>
                                <td style="font-weight: 600; color: #1A1B4B;">{{ $book->title }}</td>
                                <td>{{ $book->author }}</td>
                                <td><span class="badge badge-gray">{{ $book->category }}</span></td>
                                <td>{{ $book->shelf_location ?? '—' }}</td>
                                <td>
                                    @if($book->copies_available > 0)
                                        <span class="badge badge-success">{{ $book->copies_available }} / {{ $book->copies_total }} available</span>
                                    @else
                                        <span class="badge badge-danger">Out of stock</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
