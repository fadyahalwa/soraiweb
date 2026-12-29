<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_number }} | {{ $profile?->brand_name ?: 'SORAIWEB' }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            body { background: #fff !important; color: #171717 !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-[#f2efe8] p-6 text-[#171717] sm:p-10">
    <div class="mx-auto max-w-3xl">
        <div class="no-print mb-5 flex items-center justify-between">
            <a href="{{ route('finance.index', ['tab' => 'invoices']) }}" class="text-xs font-semibold text-[#735e46] hover:underline">Kembali ke Invoice</a>
            <button type="button" onclick="window.print()" class="min-h-[40px] rounded-[4px] bg-[#171717] px-4 text-xs font-semibold text-[#f2efe8]">Cetak / Simpan PDF</button>
        </div>

        <article class="rounded-[4px] border border-[#c6bbaa] bg-white p-8 sm:p-10">
            <header class="flex flex-wrap items-start justify-between gap-6 border-b border-[#c6bbaa] pb-6">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="font-heading grid h-8 w-8 place-items-center rounded-[2px] bg-[#171717] text-xs font-semibold text-[#f2efe8]">SW</span>
                        <span class="font-heading text-lg font-semibold tracking-[0.06em] uppercase">{{ $profile?->brand_name ?: 'SORAIWEB' }}</span>
                    </div>
                    <p class="mt-2 text-xs text-[#66625b]">{{ $profile?->legal_name ?: '' }}</p>
                    <p class="text-xs text-[#66625b]">{{ $profile?->email ?: '' }} {{ $profile?->phone ? '· ' . $profile->phone : '' }}</p>
                </div>
                <div class="text-right">
                    <p class="text-[11px] font-semibold tracking-[0.06em] text-[#66625b] uppercase">Invoice</p>
                    <h1 class="font-heading mt-1 text-2xl font-medium tabular-nums">{{ $invoice->invoice_number }}</h1>
                    <p class="mt-1 text-xs text-[#66625b] tabular-nums">Terbit: {{ $invoice->issued_at?->format('d M Y') }}</p>
                    <p class="text-xs text-[#66625b] tabular-nums">Jatuh Tempo: {{ $invoice->due_date?->format('d M Y') ?? '-' }}</p>
                </div>
            </header>

            <section class="mt-6 grid grid-cols-1 gap-4 text-xs sm:grid-cols-2">
                <div>
                    <p class="text-[10px] font-semibold tracking-[0.06em] text-[#66625b] uppercase">Ditagihkan Kepada</p>
                    <p class="mt-1 text-sm font-semibold text-[#171717]">{{ $invoice->client?->name ?? '-' }}</p>
                    <p class="text-[#66625b]">{{ $invoice->client?->company_name ?: '' }}</p>
                    <p class="text-[#66625b]">{{ $invoice->client?->email ?: '' }}</p>
                </div>
                <div class="sm:text-right">
                    <p class="text-[10px] font-semibold tracking-[0.06em] text-[#66625b] uppercase">Status</p>
                    <p class="mt-1 text-sm font-semibold uppercase">{{ $invoice->status }}</p>
                    @if ($invoice->project)
                        <p class="text-[#66625b]">Proyek: {{ $invoice->project->name }}</p>
                    @endif
                </div>
            </section>

            <table class="mt-8 w-full text-left text-xs">
                <thead class="border-y border-[#171717] text-[10px] font-semibold tracking-[0.06em] uppercase">
                    <tr>
                        <th class="py-2.5">Deskripsi</th>
                        <th class="py-2.5 text-right">Qty</th>
                        <th class="py-2.5 text-right">Harga Satuan</th>
                        <th class="py-2.5 text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#c6bbaa]">
                    @foreach ($invoice->details as $d)
                        <tr>
                            <td class="py-3 font-medium">{{ $d->description }}</td>
                            <td class="py-3 text-right tabular-nums">{{ rtrim(rtrim((string) $d->quantity, '0'), '.') }}</td>
                            <td class="py-3 text-right tabular-nums">Rp {{ number_format((float) $d->unit_price, 0, ',', '.') }}</td>
                            <td class="py-3 text-right font-semibold tabular-nums">Rp {{ number_format((float) $d->line_total, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-6 flex justify-end">
                <dl class="w-full max-w-xs space-y-2 text-xs">
                    <div class="flex justify-between"><dt class="text-[#66625b]">Subtotal</dt><dd class="tabular-nums">Rp {{ number_format((float) $invoice->subtotal, 0, ',', '.') }}</dd></div>
                    @if ((float) $invoice->discount > 0)
                        <div class="flex justify-between"><dt class="text-[#66625b]">Diskon</dt><dd class="tabular-nums">- Rp {{ number_format((float) $invoice->discount, 0, ',', '.') }}</dd></div>
                    @endif
                    @if ((float) $invoice->tax_amount > 0)
                        <div class="flex justify-between"><dt class="text-[#66625b]">PPN (11%)</dt><dd class="tabular-nums">Rp {{ number_format((float) $invoice->tax_amount, 0, ',', '.') }}</dd></div>
                    @endif
                    <div class="flex justify-between border-t border-[#171717] pt-2 text-sm font-semibold">
                        <dt>Total</dt>
                        <dd class="tabular-nums">Rp {{ number_format((float) $invoice->total, 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>

            @if ($invoice->notes)
                <footer class="mt-8 border-t border-[#c6bbaa] pt-4 text-xs text-[#66625b]">
                    <p class="font-semibold text-[#171717]">Catatan</p>
                    <p class="mt-1">{{ $invoice->notes }}</p>
                </footer>
            @endif
        </article>
    </div>
</body>
</html>
