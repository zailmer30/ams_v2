@php
    $officer = fn (string $key) => $r['signatories'][$key];
@endphp

<table class="grid">
    <tr>
        <td colspan="3" style="border-right: 0;">
            @include('pdf.partials.letterhead', ['location' => 'Brgy. Matti, Digos City', 'rightLogo' => false])
        </td>
        <td style="border-left: 0; vertical-align: middle; width: 26%;" class="center">
            <div class="bold" style="font-size: 12pt;">DISBURSEMENT VOUCHER</div>
            <div style="margin-top: 6pt;">No. ____________</div>
        </td>
    </tr>
    <tr>
        <td class="bold" style="width: 18%;">Mode of Payment</td>
        <td colspan="3">
            @include('pdf.partials.box', ['checked' => false, 'label' => 'Check'])&nbsp;&nbsp;&nbsp;
            @include('pdf.partials.box', ['checked' => false, 'label' => 'Cash'])&nbsp;&nbsp;&nbsp;
            @include('pdf.partials.box', ['checked' => false, 'label' => 'Others'])
        </td>
    </tr>
    <tr>
        <td class="bold">Payee</td>
        <td class="bold">Land Bank of the Philippines</td>
        <td style="width: 20%;">TIN/Employee No.</td>
        <td>Obligation Request No.<br><span class="bold">{{ $r['control_number'] }}</span></td>
    </tr>
    <tr>
        <td class="bold">Address</td>
        <td>Digos City, {{ $r['province'] }}</td>
        <td>Responsibility Center</td>
        <td>{{ $r['fund_source_code'] }}</td>
    </tr>
    <tr>
        <th colspan="3">EXPLANATION</th>
        <th>AMOUNT</th>
    </tr>
    <tr>
        <td colspan="3" style="height: 190pt;">
            <div>Payment for:</div>
            <div style="margin-top: 6pt;">Financial assistance to <span class="bold upper">{{ $r['client_name_last_first'] }}</span> as per attached supporting documents.</div>
            <div style="margin-top: 40pt;" class="bold">DUE TO BIR:</div>
            <div>Business Tax (VAT/Non-VAT): ____________</div>
            <div>Income Tax (Rent/Salaries/Honoraria): ____________</div>
            <div class="bold" style="margin-top: 6pt;">LIQUIDATING DAMAGES: ____________</div>
        </td>
        <td class="right">&#8369; {{ $r['amount_plain'] }}</td>
    </tr>
    <tr>
        <td colspan="4">
            <div class="small">This transaction is necessary, valid, proper, lawful and incurred under my direct supervision:</div>
            <div class="sign" style="padding-top: 18pt;">
                <div class="name"></div>
                <div class="title">Head of Department or Office</div>
            </div>
        </td>
    </tr>
</table>

<table class="grid" style="margin-top: -0.8pt;">
    <tr>
        <td style="width: 50%;">
            <div class="bold">A. Certified</div>
            <div class="small">@include('pdf.partials.box', ['checked' => true, 'label' => 'Allotment obligated for the purpose as indicated above'])</div>
            <div class="small">@include('pdf.partials.box', ['checked' => true, 'label' => 'Supporting documents complete'])</div>
        </td>
        <td>
            <div class="bold">B. Certified</div>
            <div class="small">Funds Available</div>
        </td>
    </tr>
    <tr>
        @foreach ([['accountant', 'Head, Accounting Unit/Authorized Representative'], ['treasurer', 'Treasurer/Authorized Representative']] as $block)
            <td style="padding: 0;">
                @include('pdf.partials.signatory-table', ['name' => $officer($block[0])['name'], 'title' => $officer($block[0])['title'], 'caption' => $block[1]])
            </td>
        @endforeach
    </tr>
    <tr>
        <td><div class="bold">C. Approved for Payment</div></td>
        <td><div class="bold">D. Received Payment</div></td>
    </tr>
    <tr>
        <td style="padding: 0;">
            @include('pdf.partials.signatory-table', ['name' => $officer('governor')['name'], 'title' => $officer('governor')['title'], 'caption' => 'Agency Head/Authorized Representative'])
        </td>
        <td style="padding: 0;">
            <table>
                @foreach (['Check No.', 'Bank Name', 'Signature', 'Printed Name', 'Date', 'OR/Other Documents', 'JEV No.'] as $field)
                    <tr><td style="padding: 3pt 4pt; width: 36%;">{{ $field }}</td><td style="padding: 3pt 4pt; height: 15pt;"></td></tr>
                @endforeach
            </table>
        </td>
    </tr>
</table>
