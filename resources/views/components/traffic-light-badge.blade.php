@props(['task', 'traffic'])

@if(!empty($traffic['has_timer']))
    @php
        $light = $traffic['light']?->value ?? 'green';
        $styles = match ($light) {
            'green' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
            'orange' => 'bg-amber-50 border-amber-200 text-amber-800',
            'red', 'expired' => 'bg-rose-50 border-rose-200 text-rose-800',
            default => 'bg-slate-50 border-slate-200 text-slate-700',
        };
        $dot = match ($light) {
            'green' => 'bg-emerald-500',
            'orange' => 'bg-amber-500',
            'red', 'expired' => 'bg-rose-500',
            default => 'bg-slate-400',
        };
    @endphp
    <div data-traffic-light
         data-start-iso="{{ $traffic['start_iso'] }}"
         data-end-iso="{{ $traffic['end_iso'] }}"
         data-green-min="{{ config('control_tareas.traffic_light.green_min_percent', 50) }}"
         data-orange-min="{{ config('control_tareas.traffic_light.orange_min_percent', 20) }}"
         data-expire-url="{{ route('tasks.status.update', $task) }}"
         class="mt-2.5 flex items-center justify-between gap-2 rounded-lg border px-2.5 py-1.5 text-xs font-medium {{ $styles }}">
        <span class="inline-flex items-center gap-1.5">
            <span data-tl-dot class="h-2 w-2 rounded-full {{ $dot }}"></span>
            <span data-tl-label>{{ $traffic['light']?->label() ?? 'En tiempo' }}</span>
        </span>
        <span data-tl-countdown class="font-mono font-semibold">
            {{ number_format((float) ($traffic['percent_remaining'] ?? 0), 0) }}%
        </span>
    </div>
@endif
