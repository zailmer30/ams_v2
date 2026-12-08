@include('pdf.partials.letterhead', ['location' => 'Matti, Digos City'])

<div style="margin-top: 22pt; font-size: 11pt; line-height: 1.7;">
    <div class="center bold" style="font-size: 11pt;">PROVINCIAL SOCIAL WELFARE &amp; DEVELOPMENT OFFICE</div>
    <div class="center bold" style="font-size: 15pt; margin-top: 18pt; letter-spacing: 1pt;">CERTIFICATE OF ELIGIBILITY</div>

    <p style="margin-top: 26pt; text-align: justify; text-indent: 30pt;">
        This is to certify that <span class="bold u">{{ $r['client_name'] }}, {{ $r['client_age'] }} years old</span>,
        of legal age and a bonafide resident of <span class="bold u">{{ $r['client_residence'] }}</span>, has been
        found to be eligible to receive Financial Assistance after an interview and Case Summary Report has been made.
    </p>

    <p style="text-align: justify; text-indent: 30pt;">
        Records of Case Summary are in the confidential file of the Provincial Social Welfare and Development Office.
        Client is recommended for Financial Assistance in the amount of
        <span class="bold u">{{ $r['amount_words'] }} ONLY ({{ $r['amount'] }})</span>.
    </p>

    <p style="text-align: justify; text-indent: 30pt;">
        Done this <span class="bold u">{{ $r['issued_day'] }}<sup>{{ $r['issued_suffix'] }}</sup></span> day of
        <span class="bold u">{{ $r['issued_month_year'] }}</span> at
        <span class="bold u">Matti, Digos City, {{ $r['province'] }}</span>.
    </p>

    <table style="margin-top: 40pt;">
        <tr>
            <td style="width: 45%;"></td>
            <td class="center">
                <div class="bold u upper">{{ $r['signatories']['pswd_officer']['name'] }}</div>
                <div style="font-size: 9pt;">{{ $r['signatories']['pswd_officer']['title'] }}</div>
            </td>
        </tr>
    </table>

    <div style="margin-top: 30pt;">Approved by:</div>
    <table style="margin-top: 26pt;">
        <tr>
            <td style="width: 45%;"></td>
            <td class="center">
                <div class="bold u upper">{{ $r['signatories']['governor']['name'] }}</div>
                <div style="font-size: 9pt;">{{ $r['signatories']['governor']['title'] }}</div>
            </td>
        </tr>
    </table>
</div>
