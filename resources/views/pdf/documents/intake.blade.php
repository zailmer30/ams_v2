@php
    $field = fn (string $label, string $value, string $width = 'auto') => ['label' => $label, 'value' => $value, 'width' => $width];
    $personRows = function (?array $person, bool $withRelationship) use ($field, $r): array {
        $p = $person ?? array_fill_keys(['last_name', 'first_name', 'middle_name', 'suffix', 'street', 'barangay', 'municipality', 'contact_number', 'birthdate', 'age', 'gender', 'civil_status', 'occupation', 'earnings', 'relationship'], '');
        $province = $person === null ? '' : $r['province'];
        $personal = [
            $field('Mobile No.', $p['contact_number'], '14%'),
            $field('Birthdate', $p['birthdate'], '12%'),
            $field('Age', $p['age'], '6%'),
            $field('Gender', $p['gender'], '9%'),
            $field('Civil Status', $p['civil_status'], '11%'),
            $field('Occupation', $p['occupation']),
            $field('Monthly Income', $p['earnings'], '14%'),
        ];

        if ($withRelationship) {
            $personal[] = $field('Relationship to Beneficiary', $p['relationship'] ?? '', '16%');
        }

        return [
            [$field('Last Name', $p['last_name']), $field('First Name', $p['first_name']), $field('Middle Name', $p['middle_name']), $field('Ext.', $p['suffix'], '8%')],
            [$field('House No./Street/Purok', $p['street']), $field('Barangay', $p['barangay']), $field('City/Municipality', $p['municipality']), $field('Province/District', $province)],
            $personal,
        ];
    };
    $sectors = array_chunk($r['sectors'], (int) ceil(count($r['sectors']) / 4));
    $assistanceColumns = array_chunk($r['assistances'], max(1, (int) ceil(count($r['assistances']) / 2)));
@endphp

<style>
    .gis { font-size: 7.5pt; line-height: 1.2; margin: -0.1in -0.1in 0; }
    .gis .line { min-height: 10pt; padding-top: 0; }
    .gis .label { font-size: 6pt; padding-top: 0; }
    .gis .bar { margin-top: 4pt; padding: 1pt 4pt; font-size: 7.5pt; }
    .gis .grid td, .gis .grid th { padding: 1.5pt 3pt; font-size: 7pt; }
    .gis .box { width: 7pt; height: 7pt; font-size: 6pt; line-height: 6pt; margin-right: 2pt; }
    .gis .sign { padding-top: 14pt; }
    .gis .sign .name { min-width: 170pt; }
    .gis .sign .title { font-size: 7pt; }
</style>
<div class="gis">

<table>
    <tr>
        <td style="width: 70pt; vertical-align: middle;"><img src="{{ \App\Support\ReportImages::uri('pswdo-logo.jpg') }}" alt="PSWDO logo" style="height: 44pt;"></td>
        <td style="vertical-align: middle;">
            <div class="bold" style="font-size: 12pt;">CRISIS INTERVENTION UNIT</div>
            <div class="small">Capitol Compound, Brgy. Matti, Digos City, Davao del Sur</div>
        </td>
        <td class="right" style="vertical-align: middle;">
            <div class="bold" style="font-size: 13pt;">GENERAL INTAKE SHEET</div>
        </td>
    </tr>
</table>

<table style="margin-top: 6pt;">
    <tr>
        <td style="width: 34%;">QN: <span class="bold">{{ $r['control_number'] }}</span></td>
        <td style="width: 22%;">Time: <span class="bold">{{ $r['encoded_time'] }}</span></td>
        <td class="right">Date (MM/DD/YYYY): <span class="bold">{{ $r['encoded_month'] }} / {{ $r['encoded_day'] }} / {{ $r['encoded_year'] }}</span></td>
    </tr>
</table>

<div style="margin-top: 5pt; border-top: 0.8pt solid #000; border-bottom: 0.8pt solid #000; padding: 3pt 0;">
    @include('pdf.partials.box', ['checked' => $r['type'] === 'GL', 'label' => 'Guarantee Letter'])&nbsp;
    @include('pdf.partials.box', ['checked' => $r['type'] === 'CA', 'label' => 'Cash'])&nbsp;
    @include('pdf.partials.box', ['checked' => $r['type'] === 'Cheque', 'label' => 'Cheque'])
    &nbsp;|&nbsp;
    @include('pdf.partials.box', ['checked' => ! $r['is_returning'], 'label' => 'New'])&nbsp;
    @include('pdf.partials.box', ['checked' => $r['is_returning'], 'label' => 'Returning'])
    &nbsp;|&nbsp;
    @include('pdf.partials.box', ['checked' => $r['source'] === 'Walk-in', 'label' => 'Walk-in'])&nbsp;
    @include('pdf.partials.box', ['checked' => $r['source'] === 'Referral', 'label' => 'Referral'])
    &nbsp;|&nbsp;
    @include('pdf.partials.box', ['checked' => false, 'label' => 'On-Site'])&nbsp;
    @include('pdf.partials.box', ['checked' => false, 'label' => 'Off-Site'])
</div>

@foreach ([["Beneficiary's Identifying Information", $r['beneficiary'], false], ["Representative's Identifying Information", $r['representative'], true]] as [$heading, $person, $withRelationship])
    <div class="bar">{{ $heading }}</div>
    @foreach ($personRows($person, $withRelationship) as $row)
        <table style="margin-top: 2pt;">
            <tr>
                @foreach ($row as $cell)
                    <td style="width: {{ $cell['width'] }}; padding-right: 4pt;">
                        <div class="line">{{ $cell['value'] }}&nbsp;</div>
                        <div class="label">{{ $cell['label'] }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
    @endforeach
@endforeach

<div class="bar">Family Composition</div>
<table class="grid" style="margin-top: 2pt;">
    <tr>
        <th>Full Name</th>
        <th>Gender</th>
        <th>Civil Status</th>
        <th>Relation to Beneficiary</th>
        <th>Education Attainment</th>
        <th>Occupation</th>
        <th>Monthly Income</th>
    </tr>
    @forelse ($r['family'] as $member)
        <tr>
            <td>{{ $member['name'] }}</td>
            <td>{{ $member['gender'] }}</td>
            <td>{{ $member['civil_status'] }}</td>
            <td>{{ $member['relationship'] }}</td>
            <td>{{ $member['education'] }}</td>
            <td>{{ $member['occupation'] }}</td>
            <td class="right">{{ $member['income'] }}</td>
        </tr>
    @empty
        @for ($i = 0; $i < 3; $i++)
            <tr>@for ($c = 0; $c < 7; $c++)<td style="height: 11pt;"></td>@endfor</tr>
        @endfor
    @endforelse
</table>

<div class="bar">Client Sectoral</div>
<table style="margin-top: 2pt;">
    <tr>
        @foreach ($sectors as $column)
            <td style="width: 25%;">
                @foreach ($column as $sector)
                    <div>@include('pdf.partials.box', $sector)</div>
                @endforeach
            </td>
        @endforeach
    </tr>
</table>
<div style="margin-top: 1pt;">Type of Disability: <span class="bold">{{ $r['disability'] !== '' ? $r['disability'] : 'None' }}</span></div>

<div class="bar">Assistance Requested</div>
<table style="margin-top: 2pt;">
    <tr>
        <td style="width: 36%;">
            <div class="bold">@include('pdf.partials.box', ['checked' => collect($r['assistances'])->contains('checked', true), 'label' => 'Financial Assistance'])</div>
            <table>
                <tr>
                    @foreach ($assistanceColumns as $column)
                        <td style="padding-left: 8pt;">
                            @foreach ($column as $assistance)
                                <div>@include('pdf.partials.box', $assistance)</div>
                            @endforeach
                        </td>
                    @endforeach
                </tr>
            </table>
        </td>
        <td style="width: 20%;">
            <div class="bold">@include('pdf.partials.box', ['checked' => collect($r['materials'])->contains('checked', true), 'label' => 'Material Assistance'])</div>
            @foreach ($r['materials'] as $material)
                <div style="margin-left: 10pt;">@include('pdf.partials.box', $material)</div>
            @endforeach
        </td>
        <td style="width: 22%;">
            <div class="bold">@include('pdf.partials.box', ['checked' => collect($r['psychosocial'])->contains('checked', true), 'label' => 'Psychosocial Support'])</div>
            @foreach ($r['psychosocial'] as $support)
                <div style="margin-left: 10pt;">@include('pdf.partials.box', $support)</div>
            @endforeach
        </td>
        <td>
            <div class="bold">@include('pdf.partials.box', ['checked' => $r['referral'] !== '', 'label' => 'Referral'])</div>
            <div class="line" style="margin-left: 10pt; min-height: 24pt;">{{ $r['referral'] }}</div>
        </td>
    </tr>
</table>

<p style="font-size: 6.5pt; text-align: justify; margin: 4pt 0 0;">
    "I declare under oath that I personally accomplished the GIS Form and all the information provided herewith are
    TRUE, CORRECT, VALID &amp; COMPLETE pursuant to existing laws, rules and regulations of the Republic of the
    Philippines. I authorized the Agency Head/validate the contents stated herein. I also AGREE that any
    MISINTERPRETATION and information/acts to DEFRAUD the government including attached documents shall cause the
    filing of appropriate case/s against me."
</p>
<table>
    <tr>
        <td style="width: 55%;"></td>
        <td class="center">
            <div class="line" style="min-height: 12pt;"></div>
            <div class="label">Name and Signature of the Client</div>
        </td>
    </tr>
</table>

<div class="bar">Social Worker's Assessment</div>
<div style="margin-top: 2pt; min-height: 28pt; text-align: justify;">{{ $r['assessment'] }}</div>
@if ($r['records'] !== [])
    <div style="margin-top: 2pt;">Records submitted: {{ implode(', ', $r['records']) }}</div>
@endif

<div class="bar">Assistance Provided</div>
<table class="grid" style="margin-top: 3pt;">
    <tr>
        <th>Type of Assistance</th>
        <th>Amount</th>
        <th>Mode of Assistance</th>
        <th>Fund Source</th>
    </tr>
    <tr>
        <td>{{ $r['assistance_name'] }}</td>
        <td class="right">{{ $r['amount'] }}</td>
        <td>{{ $r['type_label'] }}</td>
        <td>{{ $r['fund_source_title'] }}</td>
    </tr>
</table>

<table style="margin-top: 6pt;">
    <tr>
        <td style="width: 50%;">
            <div>Interviewed by:</div>
            <div class="sign" style="padding-top: 12pt;">
                <div class="name">{{ $r['processed_by'] }}</div>
                <div class="title">Social Worker</div>
                <div class="small">(Signature over Printed Name)</div>
            </div>
        </td>
        <td>
            <div>Reviewed &amp; Approved by:</div>
            <div class="sign" style="padding-top: 12pt;">
                <div class="name">{{ $r['reviewed_by'] }}</div>
                <div class="title">Approving Authority</div>
                <div class="small">(Signature over Printed Name)</div>
            </div>
        </td>
    </tr>
</table>
</div>
