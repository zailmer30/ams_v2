@php
    $officer = fn (string $key) => $r['signatories'][$key];
@endphp

<table class="grid">
    <tr>
        <td colspan="3" style="border-right: 0;">
            @include('pdf.partials.letterhead', ['location' => 'Brgy. Matti, Digos City', 'rightLogo' => false])
        </td>
        <td colspan="2" style="border-left: 0; vertical-align: middle;" class="center">
            <div class="bold" style="font-size: 12pt;">OBLIGATION REQUEST</div>
            <div style="margin-top: 6pt;">No. <span class="bold">{{ $r['control_number'] }}</span></div>
        </td>
    </tr>
    <tr>
        <td class="bold" style="width: 16%;">PAYEE</td>
        <td colspan="4" class="bold upper">{{ $r['client_name_last_first'] }}</td>
    </tr>
    <tr>
        <td class="bold">OFFICE</td>
        <td colspan="4">&nbsp;</td>
    </tr>
    <tr>
        <td class="bold">ADDRESS</td>
        <td colspan="4">&nbsp;</td>
    </tr>
    <tr>
        <th>Responsibility Center</th>
        <th>PARTICULARS</th>
        <th style="width: 10%;">F.P.P</th>
        <th style="width: 12%;">Account Code</th>
        <th style="width: 18%;">Amount</th>
    </tr>
    <tr>
        <td class="center" style="height: 300pt;">{{ $r['fund_source_code'] }}</td>
        <td>Financial assistance as per attached supporting documents hereto in the amount of....</td>
        <td class="center">MOOE</td>
        <td></td>
        <td class="right">&#8369; {{ $r['amount_plain'] }}</td>
    </tr>
    <tr>
        <td colspan="4" class="right bold">TOTAL</td>
        <td class="right bold">&#8369; {{ $r['amount_plain'] }}</td>
    </tr>
</table>

<table class="grid" style="margin-top: -0.8pt;">
    <tr>
        <td style="width: 50%;">
            <div class="bold">A. Certified</div>
            <div class="small">@include('pdf.partials.box', ['checked' => true, 'label' => 'Charges to appropriation/allotment necessary, lawful and under my direct supervision'])</div>
        </td>
        <td>
            <div class="bold">B. Certified</div>
            <div class="small">@include('pdf.partials.box', ['checked' => true, 'label' => 'Existence of available appropriation'])</div>
        </td>
    </tr>
    <tr>
        @foreach ([['pswd_officer', 'Head, Requesting Office/Authorized Representative'], ['budget_officer', 'Head, Budget Office/Authorized Representative']] as $block)
            <td style="padding: 0;">
                @include('pdf.partials.signatory-table', ['name' => $officer($block[0])['name'], 'title' => $officer($block[0])['title'], 'caption' => $block[1]])
            </td>
        @endforeach
    </tr>
</table>
