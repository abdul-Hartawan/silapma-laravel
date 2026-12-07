@props(['status'])
@php($labels = ['pending' => 'Pending', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'tidak_valid' => 'Tidak Valid'])
@php($colors = ['pending' => 'bg-amber-100 text-amber-800', 'diproses' => 'bg-blue-100 text-blue-800', 'selesai' => 'bg-emerald-100 text-emerald-800', 'tidak_valid' => 'bg-rose-100 text-rose-800'])
<span {{ $attributes->merge(['class' => 'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold '.($colors[$status] ?? 'bg-slate-100 text-slate-700')]) }}>{{ $labels[$status] ?? $status }}</span>
