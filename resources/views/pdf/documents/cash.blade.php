<table class="grid" style="font-size: 9pt;">
    <tr>
        <td style="width: 58%; padding: 8pt;">
            <div class="center bold" style="font-size: 11pt;">FINANCIAL ASSISTANCE TO INDIGENTS</div>
            <div class="center" style="margin-top: 8pt;">PROVINCIAL GOVERNMENT OF DAVAO DEL SUR</div>
            <div class="center">LGU</div>
        </td>
        <td style="padding: 8pt;">
            <div>No: <span class="bold">{{ $r['control_number'] }}</span></div>
            <div style="margin-top: 8pt;">Date: <span class="bold">{{ $r['issued_short'] }}</span></div>
        </td>
    </tr>
    <tr>
        <td>Payee/Office: <span class="bold upper">{{ $r['client_name_last_first'] }}</span></td>
        <td rowspan="2">Responsibility Center: <span class="bold">{{ $r['fund_source_code'] }}</span></td>
    </tr>
    <tr>
        <td>Address: <span class="bold">{{ $r['client_residence'] }}</span></td>
    </tr>
    <tr>
        <td class="bold">I.&nbsp; To be filled up upon request:</td>
        <td class="bold">II.&nbsp; To be filled up upon liquidation</td>
    </tr>
    <tr>
        <td style="padding: 0;">
            <table>
                <tr>
                    <th style="border: 0; border-bottom: 0.8pt solid #000; border-right: 0.8pt solid #000; padding: 3pt;">Particulars</th>
                    <th style="border: 0; border-bottom: 0.8pt solid #000; padding: 3pt; width: 34%;">Amount</th>
                </tr>
                <tr>
                    <td class="center" style="border: 0; border-right: 0.8pt solid #000; padding: 14pt 3pt 40pt;">Financial Assistance</td>
                    <td class="center" style="border: 0; padding: 14pt 3pt 40pt;">{{ $r['amount'] }}</td>
                </tr>
            </table>
        </td>
        <td style="padding: 8pt;">
            <div>Total amount Granted: <span class="bold">{{ $r['amount'] }}</span></div>
            <div style="margin-top: 8pt;">Total amount paid: <span class="bold">{{ $r['amount'] }}</span></div>
            <div style="margin-top: 22pt;">Amount Refunded: ______________________</div>
            <div class="small" style="margin-top: 2pt;">(Reimbursed)</div>
        </td>
    </tr>
    <tr>
        <td style="padding: 8pt; height: 170pt;">
            <div class="bold">A.&nbsp; Requested by:</div>
            <div class="sign">
                <div class="name">{{ $r['reviewed_by'] }}</div>
                <div class="title">Name of Requestor</div>
            </div>
            <div class="bold" style="margin-top: 16pt;">Approved by:</div>
            <div class="sign">
                <div class="name">{{ $r['signatories']['pswd_officer']['name'] }}</div>
                <div class="title">{{ $r['signatories']['pswd_officer']['title'] }}</div>
            </div>
        </td>
        <td style="padding: 8pt;">
            <div class="sign" style="padding-top: 112pt;">
                <div class="name">{{ $r['signatories']['pswd_officer']['name'] }}</div>
                <div class="title">{{ $r['signatories']['pswd_officer']['title'] }}</div>
            </div>
        </td>
    </tr>
    <tr>
        <td style="padding: 8pt; height: 170pt;">
            <div class="bold">B.&nbsp; Paid by:</div>
            <div class="sign">
                <div class="name">{{ $r['signatories']['disbursing_officer']['name'] }}</div>
                <div class="title">{{ $r['signatories']['disbursing_officer']['title'] }}</div>
            </div>
            <div class="bold" style="margin-top: 16pt;">Cash Received by:</div>
            <div class="sign">
                <div class="name">{{ $r['reviewed_by'] }}</div>
                <div class="title">Signature over Printed Name</div>
            </div>
        </td>
        <td style="padding: 8pt;">
            <div class="bold">D.&nbsp; Approval</div>
            <div class="sign">
                <div class="name">{{ $r['signatories']['governor']['name'] }}</div>
                <div class="title">{{ $r['signatories']['governor']['title'] }}</div>
            </div>
            <div class="sign" style="padding-top: 30pt;">
                <div class="name" style="min-width: 120pt;"></div>
                <div class="title">Date</div>
            </div>
        </td>
    </tr>
</table>
