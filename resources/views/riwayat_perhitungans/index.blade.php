@extends('layouts.app')

@section('title', 'Hasil & Riwayat Evaluasi — Faency.id')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Hasil &amp; Riwayat Evaluasi</h1>
            <p class="text-sm text-slate-500 mt-0.5">Arsip hasil perhitungan peringkat supplier beserta konfigurasi kriteria dan bobotnya.</p>
        </div>
        <a href="{{ route('sesi-keputusans.index') }}"
           class="px-4 py-2 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition shrink-0">
            Ke Sesi Penilaian
        </a>
    </div>

    <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        @if ($riwayats->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3.5 text-left">Tanggal &amp; Waktu</th>
                            <th class="px-4 py-3.5 text-left">Sesi Evaluasi</th>
                            <th class="px-4 py-3.5 text-left">Cakupan Hitung</th>
                            <th class="px-4 py-3.5 text-left">Peringkat #1</th>
                            <th class="px-4 py-3.5 text-left">Dihitung Oleh</th>
                            <th class="px-5 py-3.5 text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($riwayats as $r)
                            @php $top = $r->hasilPerhitungans->first(); @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3.5 text-xs text-slate-600 whitespace-nowrap tabular-nums">
                                    {{ $r->waktu->format('d M Y, H:i') }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <a href="{{ route('riwayat-perhitungans.show', $r) }}" class="font-semibold text-slate-900 hover:text-teal-700 text-[13.5px]">
                                        {{ $r->sesiKeputusan->nama }}
                                    </a>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap tabular-nums">
                                    {{ $r->hasil_perhitungans_count }} supplier &middot; {{ $r->ideal_perhitungans_count }} kriteria
                                </td>
                                <td class="px-4 py-3.5 text-xs whitespace-nowrap">
                                    @if ($top)
                                        <span class="font-semibold text-slate-900">{{ $top->sesiAlternatif->alternatif->nama }}</span>
                                        <span class="ml-1 text-teal-700 font-semibold tabular-nums">({{ number_format($top->nilai_preferensi, 4) }})</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-slate-500 whitespace-nowrap">
                                    {{ $r->user?->nama ?? '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        @if (($sesiRunCounts[$r->sesi_keputusans_id] ?? 0) >= 2)
                                            <a href="{{ route('riwayat-perhitungans.compare', ['sesi_id' => $r->sesi_keputusans_id]) }}"
                                               class="px-2.5 py-1.5 rounded-md border border-teal-200 bg-teal-50/70 hover:bg-teal-100/70 text-teal-800 text-xs font-semibold transition">
                                                Bandingkan ({{ $sesiRunCounts[$r->sesi_keputusans_id] }})
                                            </a>
                                        @endif
                                        <a href="{{ route('riwayat-perhitungans.show', $r) }}"
                                           class="px-3 py-1.5 rounded-md bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold transition">
                                            Buka Laporan
                                        </a>
                                        <form action="{{ route('riwayat-perhitungans.destroy', $r) }}" method="POST" class="inline"
                                              onsubmit="return confirm('Hapus arsip laporan perhitungan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus laporan"
                                                    class="p-1.5 rounded-md text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($riwayats->hasPages())
                <div class="px-5 py-3 border-t border-slate-200 text-xs text-slate-500">
                    {{ $riwayats->links() }}
                </div>
            @endif
        @else
            <div class="p-12 text-center">
                <p class="text-sm font-semibold text-slate-800">Belum ada riwayat perhitungan</p>
                <p class="text-xs text-slate-500 mt-1 mb-4">Laporan akan otomatis tersimpan setiap kali Anda menghitung peringkat pada sesi penilaian.</p>
                <a href="{{ route('sesi-keputusans.index') }}" class="inline-flex px-4 py-2 rounded-md bg-teal-700 text-white text-xs font-semibold hover:bg-teal-800">
                    Mulai Penilaian Supplier
                </a>
            </div>
        @endif
    </div>
</div>
@endsection
