@if ($triage || $tags || $sla['state'] != \App\Fp\Sla\SlaService::STATE_NONE)
<div class="fp-conv-panel">
    @if ($sla['state'] != \App\Fp\Sla\SlaService::STATE_NONE)
        <div class="fp-conv-chip fp-sla-{{ $sla['state'] }}" title="Pelanggan menunggu sejak {{ $sla['since']->format('d/m/Y H:i') }}">
            <i class="glyphicon glyphicon-time"></i>
            @if ($sla['state'] == \App\Fp\Sla\SlaService::STATE_BREACHED)
                SLA terlewati {{ \App\Fp\Sla\SlaService::formatDuration(abs($sla['minutes'])) }}
            @else
                Balas sebelum {{ $sla['due_at']->format('d/m H:i') }} ({{ \App\Fp\Sla\SlaService::formatDuration($sla['minutes']) }} lagi)
            @endif
            <span class="fp-muted">&middot; target {{ $sla['hours'] }} jam ({{ $conversation->getPriorityName() }})</span>
        </div>
    @endif
    @if ($triage)
        <div class="fp-conv-chip fp-conv-triage">
            <i class="glyphicon glyphicon-flash"></i>
            Prioritas otomatis: <strong>{{ \App\Conversation::getPrioritiesWithNames()[$triage['priority']] ?? $triage['priority'] }}</strong>
            @if (!empty($triage['keywords']))
                <span class="fp-muted">&middot; kata kunci:
                    @foreach ($triage['keywords'] as $keyword)<code>{{ $keyword }}</code>@if (!$loop->last), @endif @endforeach
                </span>
            @endif
        </div>
    @endif
    @foreach ($tags as $tag)
        <span class="fp-tag-pill fp-tag-{{ \Illuminate\Support\Str::slug($tag) }}">{{ $tag }}</span>
    @endforeach
</div>
@endif
