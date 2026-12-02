@include('pdf.partials.letterhead', ['office' => 'PROVINCIAL SOCIAL WELFARE AND DEVELOPMENT OFFICE'])

<div style="margin-top: 28pt; font-size: 10.5pt; line-height: 1.55;">
    <div class="center bold" style="font-size: 13pt; letter-spacing: 1pt;">CRISIS INTERVENTION UNIT</div>

    <table style="margin-top: 20pt;">
        <tr>
            <td>{{ $r['issued_date'] }}</td>
            <td class="right">Control No: <span class="bold">{{ $r['control_number'] }}</span></td>
        </tr>
    </table>

    <div style="margin-top: 20pt;">
        <div class="bold upper">{{ $r['payee']['signatory_name'] }}</div>
        @if ($r['payee']['signatory_designation'] !== '')
            <div>{{ $r['payee']['signatory_designation'] }}</div>
        @endif
        <div class="u">{{ $r['payee']['name'] }}</div>
        @foreach ($r['payee']['address_lines'] as $line)
            <div>{{ $line }}</div>
        @endforeach
    </div>

    <p style="margin-top: 18pt;">Dear Sir/Madam,</p>

    <p style="text-align: justify; text-indent: 30pt;">
        This is to inform you that the <span class="bold">Provincial Social Welfare and Development Office</span> (PSWDO)
        has assessed and validated the said request for assistance through the Crisis Intervention Unit. Thus, the
        Provincial Government is using this letter to guarantee the payment amounting to
        <span class="bold">{{ $r['amount_words'] }} ONLY ({{ $r['amount'] }})</span>
        as requested by our client <span class="bold u upper">{{ $r['client_name'] }}</span>
        for the {{ $r['assistance_name'] }} of {{ $r['beneficiary_label'] }}
        <span class="bold u upper">{{ $r['beneficiary_name'] }}</span>, a bonafide resident of
        <span class="bold">{{ $r['beneficiary_residence'] }}</span>.
    </p>

    <p style="text-align: justify; text-indent: 30pt;">
        This guarantee letter is valid within fifteen (15) calendar days upon receipt by the client and is not
        convertible to cash.
    </p>

    <p style="text-align: justify; text-indent: 30pt;">
        Please be informed that the check is payable to your institution upon receipt of the Statement of Account.
    </p>

    <p style="text-align: justify; text-indent: 30pt;">
        Should you have further inquiries, you may coordinate with PSWDO-Davao del Sur Crisis Intervention Unit.
    </p>

    <p style="margin-top: 18pt;">Very truly yours,</p>

    <div style="margin-top: 30pt;">
        <div class="bold u upper">{{ $r['signatories']['pswd_officer']['name'] }}</div>
        <div>{{ $r['signatories']['pswd_officer']['title'] }}</div>
    </div>
</div>

<div style="margin-top: 60pt;">
    <img src="{{ \App\Support\ReportImages::uri('pswdo-footer.png') }}" alt="PSWDO contact details" style="width: 100%;">
</div>
