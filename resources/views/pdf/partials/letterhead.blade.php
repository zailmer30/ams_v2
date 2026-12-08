<table class="letterhead">
    <tr>
        <td class="logo"><img src="{{ \App\Support\ReportImages::uri('province-seal.png') }}" alt="Province of Davao del Sur seal"></td>
        <td class="text">
            <div>Republic of the Philippines</div>
            <div class="bold">PROVINCE OF DAVAO DEL SUR</div>
            @isset($office)
                <div class="office">{{ $office }}</div>
            @endisset
            <div class="small">{{ $location ?? 'Capitol Compound, Brgy. Matti, Digos City' }}</div>
        </td>
        <td class="logo">
            @if ($rightLogo ?? true)
                <img src="{{ \App\Support\ReportImages::uri('pswdo-mark.jpg') }}" alt="PSWDO logo">
            @endif
        </td>
    </tr>
</table>
