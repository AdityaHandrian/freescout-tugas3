@extends('layouts.app')

@section('title', 'Insights')
@section('body_class', 'fp-insights-page')

@section('content')
@php
    $kpi = $stats['kpi'];
    $fmt_minutes = function ($m) {
        if ($m === null) { return '–'; }
        return \App\Fp\Sla\SlaService::formatDuration($m);
    };
    $sla_total = array_sum($stats['sla']);
@endphp
<div class="container fp-insights">
    <div class="fp-page-head">
        <div>
            <h1>Insights</h1>
            <p class="fp-muted">Ringkasan layanan pelanggan &middot; diperbarui {{ now()->format('d/m/Y H:i') }}</p>
        </div>
        <div class="fp-legend-sla">
            <span class="fp-dot fp-dot-ok"></span> Aman
            <span class="fp-dot fp-dot-warning"></span> Hampir habis
            <span class="fp-dot fp-dot-breached"></span> Terlewati
        </div>
    </div>

    @if (!$has_mailboxes)
        <div class="fp-card"><p>Anda belum memiliki akses ke mailbox mana pun.</p></div>
    @else

    <div class="fp-kpis">
        <div class="fp-kpi">
            <div class="fp-kpi-label">Tiket terbuka</div>
            <div class="fp-kpi-value">{{ $kpi['open'] }}</div>
            <div class="fp-kpi-sub">{{ $kpi['unassigned'] }} belum ditugaskan</div>
        </div>
        <div class="fp-kpi fp-kpi-danger">
            <div class="fp-kpi-label">SLA terlewati</div>
            <div class="fp-kpi-value">{{ $stats['sla']['breached'] }}</div>
            <div class="fp-kpi-sub">{{ $stats['sla']['warning'] }} hampir habis</div>
        </div>
        <div class="fp-kpi">
            <div class="fp-kpi-label">Tiket baru hari ini</div>
            <div class="fp-kpi-value">{{ $kpi['new_today'] }}</div>
            <div class="fp-kpi-sub">{{ $kpi['closed_7d'] }} selesai 7 hari terakhir</div>
        </div>
        <div class="fp-kpi">
            <div class="fp-kpi-label">Rata-rata balasan pertama</div>
            <div class="fp-kpi-value">{{ $fmt_minutes($kpi['first_reply_minutes']) }}</div>
            <div class="fp-kpi-sub">30 hari terakhir</div>
        </div>
        <div class="fp-kpi fp-kpi-success">
            <div class="fp-kpi-label">Balasan pertama sesuai SLA</div>
            <div class="fp-kpi-value">{{ $kpi['sla_met_percent'] === null ? '–' : $kpi['sla_met_percent'].'%' }}</div>
            <div class="fp-kpi-sub">30 hari terakhir</div>
        </div>
    </div>

    <div class="fp-grid fp-grid-2-1">
        <div class="fp-card">
            <div class="fp-card-head">
                <h3>Tiket masuk vs selesai</h3>
                <span class="fp-muted">14 hari terakhir</span>
            </div>
            @php
                $trend = $stats['trend'];
                $max = max(1, max(array_map(function ($d) { return max($d['new'], $d['closed']); }, $trend)));
                $w = 700; $h = 220; $pad_l = 28; $pad_b = 26; $pad_t = 10;
                $slot = ($w - $pad_l) / count($trend);
                $bw = max(4, $slot * 0.32);
                $scale = ($h - $pad_b - $pad_t) / $max;
                $step = max(1, (int)ceil($max / 4));
            @endphp
            <svg class="fp-chart" viewBox="0 0 {{ $w }} {{ $h }}" role="img" aria-label="Grafik tiket masuk dan selesai per hari">
                @for ($v = 0; $v <= $max; $v += $step)
                    @php $y = $h - $pad_b - $v * $scale; @endphp
                    <line x1="{{ $pad_l }}" x2="{{ $w }}" y1="{{ $y }}" y2="{{ $y }}" class="fp-grid-line"/>
                    <text x="{{ $pad_l - 6 }}" y="{{ $y + 4 }}" class="fp-axis" text-anchor="end">{{ $v }}</text>
                @endfor
                @foreach ($trend as $i => $d)
                    @php $x = $pad_l + $i * $slot + $slot / 2; @endphp
                    <rect x="{{ $x - $bw - 1 }}" y="{{ $h - $pad_b - $d['new'] * $scale }}" width="{{ $bw }}" height="{{ $d['new'] * $scale }}" rx="2" class="fp-bar-new"><title>{{ $d['label'] }}: {{ $d['new'] }} masuk</title></rect>
                    <rect x="{{ $x + 1 }}" y="{{ $h - $pad_b - $d['closed'] * $scale }}" width="{{ $bw }}" height="{{ $d['closed'] * $scale }}" rx="2" class="fp-bar-closed"><title>{{ $d['label'] }}: {{ $d['closed'] }} selesai</title></rect>
                    @if ($i % 2 == 0 || $loop->last)
                        <text x="{{ $x }}" y="{{ $h - 8 }}" class="fp-axis" text-anchor="middle">{{ $d['label'] }}</text>
                    @endif
                @endforeach
            </svg>
            <div class="fp-chart-legend">
                <span><i class="fp-sw fp-sw-new"></i> Masuk</span>
                <span><i class="fp-sw fp-sw-closed"></i> Selesai</span>
            </div>
        </div>

        <div class="fp-card">
            <div class="fp-card-head"><h3>Status SLA</h3><span class="fp-muted">tiket menunggu balasan</span></div>
            @php
                $r = 62; $c = 2 * M_PI * $r; $offset = 0;
                $parts = [['ok', $stats['sla']['ok']], ['warning', $stats['sla']['warning']], ['breached', $stats['sla']['breached']]];
            @endphp
            <div class="fp-donut-wrap">
                <svg class="fp-donut" viewBox="0 0 160 160" role="img" aria-label="Status SLA">
                    <circle cx="80" cy="80" r="{{ $r }}" class="fp-donut-bg"/>
                    @if ($sla_total)
                        @foreach ($parts as $part)
                            @if ($part[1])
                                @php $len = $c * $part[1] / $sla_total; @endphp
                                <circle cx="80" cy="80" r="{{ $r }}" class="fp-donut-seg fp-seg-{{ $part[0] }}"
                                    stroke-dasharray="{{ $len }} {{ $c - $len }}" stroke-dashoffset="{{ -$offset }}" transform="rotate(-90 80 80)"/>
                                @php $offset += $len; @endphp
                            @endif
                        @endforeach
                    @endif
                    <text x="80" y="78" text-anchor="middle" class="fp-donut-value">{{ $sla_total }}</text>
                    <text x="80" y="98" text-anchor="middle" class="fp-donut-label">menunggu</text>
                </svg>
                <ul class="fp-donut-legend">
                    <li><span class="fp-dot fp-dot-ok"></span> Aman <strong>{{ $stats['sla']['ok'] }}</strong></li>
                    <li><span class="fp-dot fp-dot-warning"></span> Hampir habis <strong>{{ $stats['sla']['warning'] }}</strong></li>
                    <li><span class="fp-dot fp-dot-breached"></span> Terlewati <strong>{{ $stats['sla']['breached'] }}</strong></li>
                </ul>
            </div>
        </div>
    </div>

    <div class="fp-grid fp-grid-3">
        @php
            $bar_lists = [
                ['Prioritas tiket terbuka', collect($stats['priorities'])->mapWithKeys(function ($p) { return [$p['name'] => $p['count']]; })->toArray(), 'priority', collect($stats['priorities'])->mapWithKeys(function ($p) { return [$p['name'] => $p['color']]; })->toArray()],
                ['Topik (tag otomatis, 30 hari)', $stats['tags'], 'tag', []],
                ['Beban kerja agen', $stats['agents'], 'agent', []],
            ];
        @endphp
        @foreach ($bar_lists as $list)
            <div class="fp-card">
                <div class="fp-card-head"><h3>{{ $list[0] }}</h3></div>
                @php $list_max = max(1, max(array_merge([0], array_values($list[1])))); @endphp
                @forelse ($list[1] as $name => $count)
                    <div class="fp-hbar">
                        <div class="fp-hbar-label">{{ $name }}</div>
                        <div class="fp-hbar-track"><div class="fp-hbar-fill fp-hbar-{{ $list[2] }}" style="width: {{ round($count * 100 / $list_max) }}%; @if (!empty($list[3][$name])) background: #{{ $list[3][$name] }}; @endif"></div></div>
                        <div class="fp-hbar-value">{{ $count }}</div>
                    </div>
                @empty
                    <p class="fp-muted">Belum ada data.</p>
                @endforelse
            </div>
        @endforeach
    </div>

    <div class="fp-card">
        <div class="fp-card-head"><h3>Perlu segera dibalas</h3><span class="fp-muted">diurutkan dari batas waktu terdekat</span></div>
        @if (count($stats['overdue']))
            <table class="fp-table">
                <thead><tr><th>Tiket</th><th>Subjek</th><th>Pelanggan</th><th>Prioritas</th><th>Agen</th><th>SLA</th></tr></thead>
                <tbody>
                @foreach ($stats['overdue'] as $item)
                    @php $conv = $item['conversation']; $sla = $item['sla']; @endphp
                    <tr>
                        <td><a href="{{ $conv->url() }}">#{{ $conv->number }}</a></td>
                        <td><a href="{{ $conv->url() }}">{{ $conv->subject }}</a></td>
                        <td>{{ $conv->customer_email }}</td>
                        <td>@include('conversations/partials/priority_tag', ['conversation' => $conv])@if ($conv->getPriority() == \App\Conversation::getPriorityDefault()){{ $conv->getPriorityName() }}@endif</td>
                        <td>{{ $conv->user ? $conv->user->getFullName() : '–' }}</td>
                        <td><span class="fp-badge fp-sla-{{ $sla['state'] }}">{{ $sla['label'] }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @else
            <p class="fp-muted">Semua tiket masih dalam batas SLA.</p>
        @endif
    </div>
    @endif
</div>
@endsection
