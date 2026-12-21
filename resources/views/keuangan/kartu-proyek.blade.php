<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px;padding:0 var(--pad);margin-top:12px">
    @foreach ($proyek as $p)
        <div style="border:1px solid var(--hairline-strong);border-radius:10px;padding:14px 16px;background:var(--canvas);display:flex;flex-direction:column;gap:10px">
            <div>
                <div style="font-weight:700;font-size:15px;color:var(--text)">{{ $p['nama'] }}</div>
                <div class="id">{{ $p['status'] }}</div>
            </div>
            <div>
                <div class="id">Saldo dana</div>
                <div style="font-size:20px;font-weight:700;font-variant-numeric:tabular-nums">{{ \App\Support\Rupiah::format($p['saldo']) }}</div>
            </div>
            <div>
                <div style="background:var(--mist);height:8px;border-radius:4px"><div style="width:{{ $p['persen'] }}%;background:var(--deep);height:100%;border-radius:4px"></div></div>
                <div class="id">{{ $p['persen'] }}% pencapaian dari target</div>
            </div>
            <dl style="display:grid;grid-template-columns:auto 1fr;gap:4px 12px;margin:0;font-size:13px">
                <dt style="color:var(--text-meta)">Target</dt><dd style="margin:0;text-align:right;font-variant-numeric:tabular-nums">{{ \App\Support\Rupiah::format($p['anggaran']) }}</dd>
                <dt style="color:var(--text-meta)">Dana masuk</dt><dd style="margin:0;text-align:right;font-variant-numeric:tabular-nums">{{ \App\Support\Rupiah::format($p['masuk']) }}</dd>
                <dt style="color:var(--text-meta)">Keluar</dt><dd style="margin:0;text-align:right;font-variant-numeric:tabular-nums">{{ \App\Support\Rupiah::format($p['keluar']) }}</dd>
                @if (($p['pindahan'] ?? 0) !== 0)<dt style="color:var(--text-meta)">Pindahan dana</dt><dd style="margin:0;text-align:right;font-variant-numeric:tabular-nums">{{ $p['pindahan'] > 0 ? '+' : '−' }} {{ \App\Support\Rupiah::format(abs($p['pindahan'])) }}</dd>@endif
                <dt style="color:var(--text-meta)">Sisa target</dt><dd style="margin:0;text-align:right;font-variant-numeric:tabular-nums;color:{{ $p['sisa'] < 0 ? 'var(--tunggak-ink)' : 'inherit' }}">{{ \App\Support\Rupiah::format($p['sisa']) }}</dd>
            </dl>
        </div>
    @endforeach
</div>
