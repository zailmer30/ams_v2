<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page { size: 8.5in 13in; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #000; line-height: 1.3; }
        .page { padding: 0.45in 0.55in; page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        table { border-collapse: collapse; width: 100%; }
        td, th { vertical-align: top; padding: 0; }
        p { margin: 0 0 8pt; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .upper { text-transform: uppercase; }
        .u { text-decoration: underline; }
        .small { font-size: 7.5pt; }
        .muted { color: #333; }

        .letterhead td, .grid .letterhead td { vertical-align: middle; border: 0; padding: 0; }
        .letterhead .logo { width: 80pt; text-align: center; }
        .letterhead .logo img { height: 62pt; }
        .letterhead .text { text-align: center; line-height: 1.35; }
        .letterhead .office { font-weight: bold; font-size: 10pt; }

        .box { display: inline-block; width: 8pt; height: 8pt; border: 0.8pt solid #000; font-size: 6.5pt; line-height: 7pt; text-align: center; vertical-align: -1pt; margin-right: 3pt; }
        .line { border-bottom: 0.8pt solid #000; min-height: 12pt; padding: 1pt 2pt 0; }
        .label { font-size: 7pt; color: #222; padding-top: 1pt; }
        .grid td, .grid th { border: 0.8pt solid #000; padding: 3pt 4pt; }
        .grid th { font-weight: bold; text-align: center; font-size: 8pt; }
        .bar { background: #d9d9d9; border: 0.8pt solid #000; font-weight: bold; padding: 2pt 5pt; margin-top: 5pt; font-size: 8.5pt; }
        .sign { text-align: center; padding-top: 26pt; }
        .sign .name { font-weight: bold; text-transform: uppercase; border-bottom: 0.8pt solid #000; display: inline-block; min-width: 180pt; padding: 0 6pt; min-height: 11pt; }
        .sign .title { font-size: 8pt; }
    </style>
</head>
<body>
    @foreach ($sheets as $sheet)
        @foreach ($sheet['views'] as $view)
            <div class="page">
                @include('pdf.documents.'.$view, ['r' => $sheet['data']])
            </div>
        @endforeach
    @endforeach
</body>
</html>
