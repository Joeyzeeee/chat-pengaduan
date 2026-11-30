@props(['priority'])

@php
    $label = ucfirst((string) $priority);
    $styles = match ($priority) {
        'tinggi' => 'bg-red-50 text-red-700 border-red-200',
        'sedang' => 'bg-amber-50 text-amber-800 border-amber-200',
        'rendah' => 'bg-slate-100 text-slate-700 border-slate-300',
        default => 'bg-slate-100 text-slate-600 border-slate-200',
    };
@endphp

<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $styles }}">
    {{ $label ?: 'Belum ditetapkan' }}
</span>
