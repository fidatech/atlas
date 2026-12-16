@php $rtl = \App\Http\Middleware\SetLocale::isRtl(); $side = fn ($a) => $a === 'r' ? ($rtl ? 'left' : 'right') : ($rtl ? 'right' : 'left'); @endphp
<html><body dir="{{ $rtl ? 'rtl' : 'ltr' }}" style="font-family:vazirmatn;color:#14242B">
@include('exports._head')
@if ($meta)
    <table width="100%" style="margin-bottom:4mm;background:#F1F5F7"><tr><td style="padding:2.5mm 3.5mm;font-size:9.5pt;line-height:1.7">
        @foreach ($meta as $m)<div>{{ \App\Support\Export\Pdf::ltr($m) }}</div>@endforeach
    </td></tr></table>
@endif
<table width="100%" style="border-collapse:collapse;font-size:9pt" repeat_header="1">
    <thead><tr>
        @foreach ($cols as [$label, $align, $w])
            <th width="{{ $w }}%" style="background:#0E4A5C;color:#fff;padding:2mm 2mm;text-align:{{ $side($align) }};font-weight:bold">{{ \App\Support\Export\Pdf::ltr($label) }}</th>
        @endforeach
    </tr></thead>
    <tbody>
    @forelse ($rows as $i => $r)
        <tr>
            @foreach ($r as $j => $v)
                <td style="padding:1.6mm 2mm;border-bottom:0.2mm solid #DCE4E8;text-align:{{ $side($cols[$j][1]) }};{{ $i % 2 ? 'background:#F8FAFB;' : '' }}{{ $cols[$j][1] === 'r' ? 'white-space:nowrap;' : '' }}">{{ \App\Support\Export\Pdf::ltr($v) }}</td>
            @endforeach
        </tr>
    @empty
        <tr><td colspan="{{ count($cols) }}" style="padding:8mm;text-align:center;color:#56656B">—</td></tr>
    @endforelse
    </tbody>
    @if ($foot)
        <tfoot><tr>
            @foreach ($foot as $j => $v)
                <td style="padding:2.2mm 2mm;border-top:0.5mm solid #0E4A5C;background:#E2EEF1;font-weight:bold;text-align:{{ $side($cols[$j][1]) }};white-space:nowrap">{{ \App\Support\Export\Pdf::ltr($v) }}</td>
            @endforeach
        </tr></tfoot>
    @endif
</table>
</body></html>
