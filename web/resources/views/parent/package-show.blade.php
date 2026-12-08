<x-layouts.app :parent-dashboard="true" title="Paket Belajar - Grovehill LMS">
<section style="max-width:640px;margin:auto;padding:20px 16px 150px">
<a href="{{ route('parent.billing') }}" style="font-size:13px;color:var(--gh-green-dark)">← Pembayaran</a>
<h1 style="font-size:24px;margin:20px 0 8px">Paket {{ $package->package_no }}</h1>
<p style="font-size:13px;line-height:1.7;color:var(--gh-muted)">{{ $package->program_label }} · Mulai {{ $package->period_label }}<br>
@if($package->free_label)<strong>{{ $package->free_label }}</strong> · @endif{{ $package->session_quota }} pertemuan. Sisa jatah tetap berlaku saat bulan berganti.</p>
<div style="margin:24px 0"><strong style="font-size:30px">{{ $package->used_sessions }}</strong><span style="color:var(--gh-muted)"> / {{ $package->session_quota }} terpakai</span>
<div style="height:6px;background:var(--gh-line,#e5e7eb);border-radius:6px;margin-top:10px;overflow:hidden"><div style="height:100%;width:{{ min(100,100*$package->used_sessions/max(1,$package->session_quota)) }}%;background:var(--gh-green-dark)"></div></div></div>
@if($package->completed_on)<p style="font-size:13px">Paket selesai {{ \Carbon\Carbon::parse($package->completed_on)->locale('id')->translatedFormat('d M Y') }}.</p>
@elseif($package->projected_end_on)<p style="font-size:12px;color:var(--gh-muted)">Perkiraan sesi terakhir: {{ \Carbon\Carbon::parse($package->projected_end_on)->locale('id')->translatedFormat('d M Y') }}. Mengikuti jadwal dan pemakaian sesi yang tercatat.</p>@endif
<table style="width:100%;border-collapse:collapse;font-size:12px"><thead><tr><th style="text-align:left;padding:12px 0;border-bottom:1px solid var(--gh-line)">Sesi belajar</th><th style="text-align:right;border-bottom:1px solid var(--gh-line)">Pemakaian</th></tr></thead><tbody>
@forelse($usage as $row)<tr><td style="padding:14px 12px 14px 0;border-bottom:1px solid var(--gh-line);line-height:1.6">{{ \Carbon\Carbon::parse($row->session_date)->locale('id')->translatedFormat('d M Y') }}<br>{{ $row->topik }}</td><td style="text-align:right;white-space:nowrap;border-bottom:1px solid var(--gh-line)">{{ !$row->is_actual ? 'Rencana' : ($row->is_counted ? 'Terpakai' : 'Tidak dipotong') }}</td></tr>
@empty<tr><td colspan="2" style="padding:20px 0">Jadwal paket belum tersedia.</td></tr>@endforelse
</tbody></table>
</section>@include('parent.back-ball')
</x-layouts.app>
