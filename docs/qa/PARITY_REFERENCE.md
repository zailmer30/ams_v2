# ams_v2 Parity Reference (old AMS snapshot)

This is a field-for-field checklist for v2, taken only from the read-only old app at `/workspace/ams/AMS`. Paths below are relative to that tree. **No client personal data from the snapshot is included** — only field names, option values, and how reports bind those fields.

v2 is a new app. Use this to make sure intakes and printed reports still carry the same information. Do not copy known bugs unless the product owner explicitly chooses “copy” for that item (see Open decisions in `TEST_PLAN.md`).

v2 schema decisions already settled by Backend (independent of Elmer’s pending ok on Planner’s defaults):

- Amount columns are `decimal(12,2)`, not strings.
- The earnings field is `beneficiary_earnings` (the old column was `beneficiary_earning`; the old form posted `beneficiary_earnings`).
- Users are deactivated, never deleted. `processed_by` and `reviewed_by` are RESTRICT, not CASCADE.

The old app has **no intake status** (no Draft / For review / Approved / Released / Returned), **no dynamic roles** (users have a `type` of `admin`, `approver`, `processor`, or `guest`), and **no queue**. Those are new in v2 and have no parity target.

---

## 1. Intake types

From `app/Filament/Admin/Resources/GeneralIntakes/Schemas/GeneralIntakeForm.php` (`Radio::make('intake_type')`) and the list/report labels:

| Stored value | Form label       | Intake sheet / table label                     |
| ------------ | ---------------- | ---------------------------------------------- |
| `GL`         | Guarantee Letter | Guarantee Letter                               |
| `CA`         | Cash Advance     | Cash (table and sheet; form says Cash Advance) |
| `Cheque`     | Cheque           | Cheque                                         |

Composite packet selection (`resources/views/report/composite.blade.php`):

- `GL` → guarantee letter, then general intake sheet (`pdf_mode` true).
- `CA` → cash form, certificate of eligibility, then general intake sheet.
- Anything else (including `Cheque`) → OBR, then general intake sheet.

Intake source (`Radio::make('intake_source')` in the same form): `Walk-in`, `Referral`.

Assistance **categories** are not intake types. They are rows in `assistances` (`name`, `description`, `problem_presented`). The form’s `assistance_id` options are `Assistance::pluck('name', 'id')`. Conditional `data.*` fields key off `assistances.description` with these string comparisons in the same form file:

| `assistances.description` value | Extra `data.*` fields shown                                                        |
| ------------------------------- | ---------------------------------------------------------------------------------- |
| `hospital`                      | `data.payee`, `data.illness`, `data.bill`, `data.date`, `data.to`                  |
| `medicine`                      | `data.illness`                                                                     |
| `laboratories`                  | `data.illness`, `data.procedure`                                                   |
| `dialysis`                      | `data.illness`                                                                     |
| `burial`                        | `data.bill`, `data.date` (label: Date of Incident), `data.deceased`, `data.reason` |
| `fire`                          | `data.date` (Date of Incident), `data.items`                                       |
| `disaster`                      | `data.date` (Date of Disaster), `data.cause`, `data.time`                          |

Payees are filtered by `Payee::wherePayeeType($assistance->description)`. The payee form only offers payee types `hospital` and `burial` (`app/Filament/Admin/Resources/Payees/Schemas/PayeeForm.php`).

The database seeder’s sample assistance uses description `Assistance for hospital bills`, which would **not** match `'hospital'`. If v2 keeps description-based visibility, tests should use the exact description tokens above, not the seeder’s sentence.

---

## 2. General intake fields

### 2.1 Columns on `general_intakes`

From `database/migrations/2025_10_14_133854_create_general_intakes_table.php` and `$fillable` / `$casts` in `app/Models/GeneralIntake.php`.

| Field                        | DB type / notes                                              | Form (GeneralIntakeForm.php)                                                                                                                                                                                | Required in form?                                           |
| ---------------------------- | ------------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------- |
| `id`                         | ULID, primary                                                | generated                                                                                                                                                                                                   | —                                                           |
| `control_number`             | `string`, **unique**                                         | not a form input; set in `GeneralIntake` `creating` hook                                                                                                                                                    | —                                                           |
| `municipality_id`            | `foreignUlid`                                                | set from beneficiary (or client, if `client_is_beneficiary`) city                                                                                                                                           | set in hook / create page                                   |
| `barangay_id`                | `foreignUlid`                                                | set from beneficiary (or client) barangay                                                                                                                                                                   | set in hook / create page                                   |
| `client_last_name`           | string                                                       | Last Name                                                                                                                                                                                                   | yes                                                         |
| `client_first_name`          | string                                                       | First Name                                                                                                                                                                                                  | yes                                                         |
| `client_middle_name`         | string, nullable                                             | Middle Name                                                                                                                                                                                                 | no                                                          |
| `client_suffix`              | string, nullable                                             | Suffix: `Jr.`, `Sr.`, `I`, `II`, `III`, `IV`                                                                                                                                                                | no                                                          |
| `client_city`                | string                                                       | City / Municipality (relationship to `municipality`)                                                                                                                                                        | yes                                                         |
| `client_barangay`            | string                                                       | Barangay (options depend on city)                                                                                                                                                                           | yes                                                         |
| `client_street`              | string, nullable                                             | Street / House No. / Purok                                                                                                                                                                                  | no                                                          |
| `client_contact_number`      | string, nullable                                             | Contact Number                                                                                                                                                                                              | yes in the form (DB nullable)                               |
| `client_birthdate`           | date                                                         | Birth Date                                                                                                                                                                                                  | yes                                                         |
| `client_civil_status`        | string                                                       | `single`, `married`, `widowed`, `divorced`, `separated`                                                                                                                                                     | yes                                                         |
| `client_gender`              | string                                                       | `male`, `female`                                                                                                                                                                                            | yes                                                         |
| `client_occupation`          | string, nullable                                             | Occupation                                                                                                                                                                                                  | no                                                          |
| `client_earning`             | string, nullable                                             | Earnings (numeric UI, `₱` prefix)                                                                                                                                                                           | no                                                          |
| `client_is_beneficiary`      | boolean                                                      | “Is beneficiary”                                                                                                                                                                                            | yes                                                         |
| `client_relationship`        | string, nullable                                             | Relationship to the beneficiary: `spouse`, `child`, `sibling`, `parent`, `friend`, `relative`, `cousin`, `grandparent`, `grandchild`, `self`, `other`. Forced to `self` when the client is the beneficiary. | yes                                                         |
| `beneficiary_last_name`      | string, nullable                                             | Last Name (Beneficiary step, visible when the client is not the beneficiary)                                                                                                                                | yes when that step is visible                               |
| `beneficiary_first_name`     | string, nullable                                             | First Name                                                                                                                                                                                                  | yes when visible                                            |
| `beneficiary_middle_name`    | string, nullable                                             | Middle Name                                                                                                                                                                                                 | no                                                          |
| `beneficiary_suffix`         | string, nullable                                             | same suffix list as client                                                                                                                                                                                  | no                                                          |
| `beneficiary_city`           | string, nullable                                             | City / Municipality                                                                                                                                                                                         | yes when visible                                            |
| `beneficiary_barangay`       | string, nullable                                             | Barangay                                                                                                                                                                                                    | yes when visible                                            |
| `beneficiary_street`         | string, nullable                                             | Street / House No. / Purok                                                                                                                                                                                  | no                                                          |
| `beneficiary_contact_number` | string, nullable                                             | Contact Number                                                                                                                                                                                              | no                                                          |
| `beneficiary_birthdate`      | date, nullable                                               | Birth Date                                                                                                                                                                                                  | no (not marked required)                                    |
| `beneficiary_gender`         | string, nullable                                             | `male`, `female`                                                                                                                                                                                            | yes when visible                                            |
| `beneficiary_civil_status`   | string, nullable                                             | same civil-status list as client                                                                                                                                                                            | yes when visible                                            |
| `beneficiary_occupation`     | string, nullable                                             | Occupation                                                                                                                                                                                                  | no                                                          |
| `beneficiary_earning`        | string, nullable                                             | see known bug: form name is `beneficiary_earnings`                                                                                                                                                          | no                                                          |
| `family`                     | json, nullable                                               | Table repeater “Family Members”                                                                                                                                                                             | no                                                          |
| `data`                       | json, nullable                                               | Assistance-specific fields (`payee`, `illness`, `bill`, `procedure`, `date`, `to`, `items`, `deceased`, `reason`, `cause`, `time`). OBR also reads `data.dv_number`, which is **not** on the form.          | varies (required when visible)                              |
| `assistance_amount`          | **string** (not numeric)                                     | Assistance Amount (numeric UI, `₱` prefix)                                                                                                                                                                  | no (not marked required)                                    |
| `assistance_id`              | foreign ULID, nullable                                       | Assistance radio (from `assistances.name`)                                                                                                                                                                  | no                                                          |
| `fund_source_id`             | foreign ULID, nullable                                       | Fund Source (`fund_sources.title`)                                                                                                                                                                          | no                                                          |
| `material_assistance`        | string, nullable                                             | `food_pack`, `other_food`, `hygiene_kit`, `assistive_device`, `rice`                                                                                                                                        | no                                                          |
| `sub_category`               | json, nullable                                               | Client Sectoral checkbox list (see below)                                                                                                                                                                   | no                                                          |
| `psychosocial_support`       | string, nullable                                             | `first_aid`, `counseling`                                                                                                                                                                                   | no                                                          |
| `referral`                   | string, nullable                                             | Referral free text                                                                                                                                                                                          | no                                                          |
| `disability`                 | string, nullable                                             | Type of Disability (see below)                                                                                                                                                                              | no                                                          |
| `intake_type`                | string                                                       | `GL`, `CA`, `Cheque`                                                                                                                                                                                        | yes                                                         |
| `intake_source`              | string                                                       | `Walk-in`, `Referral`                                                                                                                                                                                       | yes                                                         |
| `intake_record`              | json (required in DB)                                        | checkbox list of supporting documents (see below)                                                                                                                                                           | yes                                                         |
| `processed_by`               | foreign ULID to `users`, **ON DELETE CASCADE**               | set on create as the current user                                                                                                                                                                           | required in DB                                              |
| `reviewed_by`                | foreign ULID to `users`, **ON DELETE CASCADE**, not nullable | form label **Approved By**; options are `User::whereType('approver')`                                                                                                                                       | not marked required in the form, but the column is required |
| `created_at`, `updated_at`   | timestamps                                                   | —                                                                                                                                                                                                           | —                                                           |

Accessors on the model (`$appends`): `client_full_name`, `client_last_first_full_name`, `beneficiary_full_name`, `beneficiary_last_first_full_name`, `client_age`, `beneficiary_age`. See known issues: when `client_is_beneficiary` is false, `clientFullName` returns the **beneficiary** and `beneficiaryFullName` returns the **client**. `clientAge` always uses `client_birthdate`.

`control_number` is **not** in `$fillable`; it is assigned in `boot()` / `creating`.

Commented-out form fields (not active, listed only so they are not mistaken for missing parity): `client_region`, `client_province`, `data.secondary_illness`.

### 2.2 Family repeater rows (`family` JSON)

From the same form (`TableRepeater::make('family')`):

| Key                    | Label                       | Options / type                                                                                  |
| ---------------------- | --------------------------- | ----------------------------------------------------------------------------------------------- |
| `name`                 | Full Name                   | text                                                                                            |
| `gender`               | Gender                      | free text (not the male/female select)                                                          |
| `civil_status`         | Civil Status                | free text                                                                                       |
| `relationship`         | Relationship to Beneficiary | text                                                                                            |
| `education_attainment` | Education Attainment        | `no formal education`, `elementary`, `high school`, `vocational`, `college`, `graduate studies` |
| `occupation`           | Occupation                  | text                                                                                            |
| `income`               | Monthly Income              | numeric, `₱` prefix                                                                             |

### 2.3 Client sectoral (`sub_category`)

`solo-parent`, `pregnant-woman`, `senior-citizen`, `ccil` (Child at Risk / CCI-L), `women-in-crisis`, `ips`, `pwd`, `distress-ofw`, `under18`, `children-ofw`, `hact-case`, `former-rebel`, `vawc`, `4p's`, `gidas-area`.

### 2.4 Disability (`disability`)

`speech`, `learning`, `psychosocial`, `deaf`, `cancer`, `mental`, `visual`, `intellectual`, `physical`, `rare`, `others`.

### 2.5 Intake record documents (`intake_record`)

`sheet` (General Intake Sheet), `justification`, `valid_id`, `medical_abstract`, `prescription`, `soa`, `treatment_protocol`, `quotation`, `summary`, `lab_request`, `note`, `funeral_contract`, `death_certificate`, `death_summary`, `referral_letter`, `case_study`, `contract_of_employment`, `certificate_of_employment`, `itr`, `others`.

### 2.6 Amount fields

| Field                 | Where defined                           | Notes for v2                                                                                                                                                                                                             |
| --------------------- | --------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `assistance_amount`   | migration: `string`; form: numeric text | Stored as a string. Widgets use `SUM(assistance_amount)` (`app/Filament/Admin/Widgets/Amount.php`, `IntakeTypeAmount.php`). That is driver-dependent (MySQL may coerce; SQLite may not). v2 should use a numeric column. |
| `client_earning`      | string, form numeric                    | Client monthly earnings.                                                                                                                                                                                                 |
| `beneficiary_earning` | string, form numeric                    | Intended beneficiary monthly earnings.                                                                                                                                                                                   |
| `data.bill`           | JSON, form “Total Bill Amount”, numeric | Shown for `hospital` and `burial`. Substituted into the assessment as `$bill`.                                                                                                                                           |
| `family[].income`     | JSON, form “Monthly Income”             | Family member income.                                                                                                                                                                                                    |

There is no approved-amount vs requested-amount split in the old schema. Fund-source yearly totals are a **v2** concept; the old dashboard widgets sum all intakes by municipality and optional `intake_type`, filtered by `created_at`, with **no status** and **no fund-source grouping**.

---

## 3. Related reference data (for intake and reports)

| Entity       | Path                                                                                                    | Fields                                                                                                                                                                                                                                                                                                           |
| ------------ | ------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Municipality | `database/migrations/2025_10_07_133643_create_municipalities_table.php`                                 | `id` (ULID), `name`, `code` (unique)                                                                                                                                                                                                                                                                             |
| Barangay     | `database/migrations/2025_10_07_133708_create_baranggays_table.php` (table name is `baranggays`)        | `id`, `municipality_id`, `name`, `code` (unique)                                                                                                                                                                                                                                                                 |
| Assistance   | `database/migrations/2025_09_09_083358_create_assistances_table.php`, `AssistanceForm.php`              | `name`, `description`, `problem_presented` (markdown; placeholders documented as `$gender`, `$relationship`, `$location`, `$illness`, `$amount` — but `IntakeService::formatAssessment` replaces `$bill`, not `$amount`, plus `$procedure`, `$date`, `$to`, `$items`, `$deceased`, `$reason`, `$time`, `$cause`) |
| Fund source  | `database/migrations/2025_10_12_082435_create_fund_sources_table.php`, `FundSourceForm.php`             | `title` (unique), `code` (unique)                                                                                                                                                                                                                                                                                |
| Payee        | `database/migrations/2025_09_10_142349_create_payees_table.php`, `PayeeForm.php`                        | `name` (unique), `title`, `address`, `signatory_name`, `signatory_designation`, `payee_type`                                                                                                                                                                                                                     |
| Setting      | `database/migrations/2026_02_18_063833_create_settings_table.php`, `SettingForm.php`, `app/helpers.php` | `key`, `value` only. Helper `settings($key)` returns the model (cached one day). Keys used in reports: `governor`, `vice governor` (commented OBR block), `pswd officer`, `disbursing officer`.                                                                                                                  |
| User         | `database/migrations/0001_01_01_000000_create_users_table.php`, `UserForm.php`                          | `name`, `email`, `password`, `type` (`admin`, `approver`, `processor`, `guest`)                                                                                                                                                                                                                                  |

`Payment` (`app/Models/Payment.php`) is an empty model with no migration in this snapshot.

---

## 4. Printed reports — fields to check in v2

Authenticated printing in the old admin table uses Spatie Laravel PDF on `report.composite` (`app/Filament/Admin/Resources/GeneralIntakes/Tables/GeneralIntakesTable.php`). The same Blade views are also mounted on **unauthenticated** GET routes in `routes/web.php`, each loading `GeneralIntake::latest()->first()` — a known bug (section 5). v2 reports must require auth and `reports.print`, and must print the **requested** record, not “latest.”

### 4.1 General Intake Sheet — `resources/views/report/intake.blade.php`

Uses `App\Services\IntakeService`.

| Printed label / control                                                                                      | Source field / logic                                                                                                                                                                          |
| ------------------------------------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| QN                                                                                                           | `control_number`                                                                                                                                                                              |
| Time                                                                                                         | `now()` (not `created_at`) as `H:i`                                                                                                                                                           |
| Date boxes MM / DD / YYYY                                                                                    | `created_at`, but the MM box uses `format('M')` (e.g. `Dec`), not a numeric month                                                                                                             |
| Guarantee Letter / Cash / Cheque                                                                             | `intake_type` `GL` / `CA` / `Cheque`                                                                                                                                                          |
| New / Returning                                                                                              | `IntakeService::checkClient`: count of intakes with the same client or beneficiary first+last name. Count `== 1` → New; otherwise Returning (the current row is included in the count)        |
| Walk-in / Referral                                                                                           | `intake_source`                                                                                                                                                                               |
| On-Site / Off-Site                                                                                           | On-Site is **hardcoded checked**; Off-Site is never bound                                                                                                                                     |
| Beneficiary name (last, first, middle, ext)                                                                  | client name if `client_is_beneficiary`, else beneficiary name                                                                                                                                 |
| House No./Street/Purok, Barangay, City/Municipality                                                          | matching street / barangay / city; names resolved via `getBarangayName` / `getMunicipalityName`                                                                                               |
| Province/District                                                                                            | hardcoded `Davao del Sur`                                                                                                                                                                     |
| Mobile No.                                                                                                   | contact number with a leading `0` prefixed in the template                                                                                                                                    |
| Birthdate, Age, Gender, Occupation, Monthly Income                                                           | birthdate `m/d/Y`; age via `calculateAge`; gender `ucwords`; earnings from `client_earning` or `beneficiary_earning` (see typo bug) as `Number::currency`                                     |
| Civil status of beneficiary                                                                                  | **not printed** (collected on the form)                                                                                                                                                       |
| Representative block                                                                                         | filled from the **client** fields only when the client is not the beneficiary; otherwise left blank. Includes relationship (`client_relationship`)                                            |
| Family Composition columns: Full Name, Gender, Civil Status, Relation, Education, Occupation, Monthly Income | `family[]` keys `name`, **`relationship` (in the Gender column)**, `civil_status`, `relationship`, `education_attainment`, `occupation`, `income`. `gender` is not printed. See known issues. |
| Client sectoral checkboxes                                                                                   | each `sub_category` token listed in §2.3                                                                                                                                                      |
| Type of Disability                                                                                           | **not printed** (collected on the form)                                                                                                                                                       |
| Assistance type checkboxes                                                                                   | `assistance_id` compared to each `Assistance` id; label is `assistance->name`                                                                                                                 |
| Material Assistance / Psychosocial Support / Referral checkboxes and referral textarea                       | **not bound** to `material_assistance`, `psychosocial_support`, or `referral`                                                                                                                 |
| Intake record / documents                                                                                    | **not printed** (collected on the form)                                                                                                                                                       |
| Assessment / problem presented                                                                               | `IntakeService::formatAssessment($record->assistance->problem_presented, $record)`                                                                                                            |
| Assistance name, amount, type, fund source                                                                   | `assistance->name`, `Number::currency(assistance_amount)`, type label Guarantee Letter / Cash / Cheque, `source->title`                                                                       |
| Interviewed by                                                                                               | `processedBy->name` (Social Worker)                                                                                                                                                           |
| Reviewed & Approved by                                                                                       | `reviewedBy->name` (Approving Authority)                                                                                                                                                      |

### 4.2 Guarantee Letter — `resources/views/report/guarantee.blade.php`

Uses `App\Services\GuaranteeService::getPayee` (`Payee::find($record->data['payee'])`). Address is split on commas into two lines.

| Printed item                | Source                                                                           |
| --------------------------- | -------------------------------------------------------------------------------- |
| Date under the header       | **hardcoded** `January 13, 2026` (not the record date)                           |
| Control No.                 | `control_number`                                                                 |
| Recipient name              | `payee->signatory_name`                                                          |
| Institution                 | `payee->name`                                                                    |
| Institution address         | `payee->address` (split)                                                         |
| Amount in words and figures | `Number::spell(assistance_amount)`, `Number::currency(assistance_amount, 'PHP')` |
| “Client” name               | `clientFullName` (see accessor swap)                                             |
| “Patient” name              | `beneficiaryFullName`                                                            |
| Residence                   | `baranggay->name`, `municipality->name`, then hardcoded `, Davao del Sur`        |
| Body text                   | Hardcoded as **Medical Assistance** (not `assistance->name`)                     |
| Validity sentence           | Hardcoded: valid 15 calendar days, not convertible to cash                       |
| Closing signatory           | **Hardcoded officer name and title** in the template, not `settings()`           |
| Header location             | Hardcoded “Capitol Compound, Brgy. Matti, Digos City”                            |

### 4.3 Certificate of Eligibility — `resources/views/report/certificate.blade.php`

Used for `CA` in the composite packet.

| Printed item                | Source                                                                                                          |
| --------------------------- | --------------------------------------------------------------------------------------------------------------- |
| Subject name and age        | `clientFullName`, `clientAge` (age is always from `client_birthdate`)                                           |
| Residence                   | **Hardcoded** `Barangay Matti, Digos City, Davao del Sur` — not the record address. Open decision: copy or fix. |
| Amount in words and figures | `Number::spell(assistance_amount)`, `Number::currency(assistance_amount, 'PHP')`                                |
| Date line                   | `now()` day, month, year (not `created_at`), and hardcoded `Matti, Digos City, Davao del Sur`                   |
| PSWDO signatory             | **Hardcoded name and title** in the template, not `settings()`                                                  |
| “Approved by”               | **Hardcoded governor name and title** in the template, not `settings('governor')`                               |

### 4.4 Cash / Financial Assistance to Indigents — `resources/views/report/cash.blade.php`

Used for `CA` in the composite packet.

| Printed item                                      | Source                                                                                                                                            |
| ------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------- |
| No.                                               | `control_number`                                                                                                                                  |
| Date                                              | **Hardcoded** `12/26/2025`                                                                                                                        |
| Payee/Office                                      | `clientLastFirstFullName`                                                                                                                         |
| Responsibility Center                             | empty (not bound)                                                                                                                                 |
| Address                                           | empty (not bound)                                                                                                                                 |
| Particulars                                       | hardcoded “Financial Assistance”                                                                                                                  |
| Amount / Total amount Granted / Total amount paid | `Number::currency(assistance_amount, 'PHP')` (three times)                                                                                        |
| Amount Refunded                                   | empty underline                                                                                                                                   |
| A. Requested by                                   | `reviewedBy->name` (not `processedBy`)                                                                                                            |
| Approved by (request side)                        | `settings('pswd officer')->value` and caption `settings('pswd officer')->key`                                                                     |
| Opposite signatory block                          | same `pswd officer` value and key                                                                                                                 |
| B. Paid by                                        | `settings('disbursing officer')->value`; caption hardcoded “Disbursing Officer”                                                                   |
| Cash Received by                                  | `reviewedBy->name` again                                                                                                                          |
| D. Approval                                       | `settings('governor')->value`; caption `Provincial {settings('governor')->key}` (the caption is the settings **key**, e.g. “Provincial governor”) |

### 4.5 Obligation Request (OBR) — `resources/views/report/obr.blade.php`

Used for non-`GL` / non-`CA` types in the composite (i.e. `Cheque`).

**Live (uncommented) bindings:**

| Printed item                | Source                                                                                  |
| --------------------------- | --------------------------------------------------------------------------------------- |
| Header location             | Hardcoded `Brgy. Matti, Digos City`                                                     |
| No.                         | `control_number`                                                                        |
| PAYEE                       | `clientLastFirstFullName`                                                               |
| OFFICE                      | empty (old `group->office` bindings are commented out)                                  |
| ADDRESS                     | empty (same)                                                                            |
| Responsibility Center       | `source->code` (fund source code)                                                       |
| PARTICULARS                 | hardcoded “Financial assistance as per attached supporting hereto in the amount of....” |
| F.P.P                       | hardcoded `MOOE`                                                                        |
| Account Code                | empty (commented)                                                                       |
| Amount                      | `number_format(assistance_amount, 2)` (appears in more than one amount box)             |
| Printed Name (PSWDO block)  | `settings('pswd officer')->value`                                                       |
| Designation under that name | `settings('pswd officer')->key`                                                         |
| DV number                   | `data['dv_number']` (not captured on the intake form)                                   |
| Approval name               | `settings('governor')->value`                                                           |
| Approval designation        | `settings('governor')->key`                                                             |

**Commented block (still in the file, around the “charges / contract” section):** `settings('governor')->setting_value` and `setting_name`, and the same for `vice governor`. The `settings` model has only `key` and `value` (`app/Models/Setting.php`). This is the OBR governor-field issue in the open decisions: copy this structure as-is, or fix it to use real setting attributes and titles.

Other `$record->group->…` references in the file are commented leftovers and are not live parity targets.

### 4.6 Composite — `resources/views/report/composite.blade.php`

No additional fields. It only chooses which of the views above to include (see §1) and always appends the intake sheet.

---

## 5. Known old-app issues that affect v2 tests

Cited so v2 tests can assert a fix (or a documented copy). None of these should be treated as “parity required” unless the owner says to copy them.

1. **`beneficiary_earnings` vs `beneficiary_earning`.** The column, model fillable, and intake sheet read `beneficiary_earning` (`database/migrations/2025_10_14_133854_create_general_intakes_table.php`, `app/Models/GeneralIntake.php`, `resources/views/report/intake.blade.php`). The form input is `TextInput::make('beneficiary_earnings')` in `GeneralIntakeForm.php`. Mass assignment will drop the posted value.
2. **`assistance_amount` stored as `string`.** Same migration. Totals use `SUM(assistance_amount)`. v2 tests should require a numeric type and consistent sums on SQLite and MySQL/Postgres.
3. **Control numbers can collide across intake types.** `creating` in `app/Models/GeneralIntake.php` increments the last five digits **per `intake_type`**, computes a `$type` prefix, then **does not use** `$type`. The value is `YYYY-MM-` + five digits, so `GL` and `CA` in the same month can generate the same number. The migration adds `unique()` on `control_number`, which would reject the second insert. A create-page hook in `app/Filament/Admin/Resources/GeneralIntakes/Pages/CreateGeneralIntake.php` also computes a next number from the last **six** digits of the latest row (any type) but **never writes** `control_number` onto `$data`. v2 must keep numbers unique across types; the exact format is an open decision.
4. **Six unauthenticated report routes.** `routes/web.php` registers `GET intake`, `guarantee`, `certificate`, `cash`, `obr`, and `composite` with no `auth` middleware, each using `GeneralIntake::latest()->first()`. v2 must require a login and `reports.print`, and must print the requested record only.
5. **OBR governor field.** Live OBR uses `settings('governor')->value` and `->key` for the title. A commented block uses non-existent `setting_value` / `setting_name`. Settings have only `key` and `value`. Open decision: copy or fix.
6. **Hardcoded certificate (and other) place text.** `resources/views/report/certificate.blade.php` hardcodes `Barangay Matti, Digos City, Davao del Sur` for the client’s residence and for the “Done this … at” line. Open decision: copy or fix. Related hardcoding (not the named open decision, but should not be silently copied): guarantee and cash dates, guarantee “Medical Assistance” wording, On-Site checked, cash Address / Responsibility Center empty, certificate and guarantee signatories as literal template names instead of settings.
7. **Name accessors swap client and beneficiary** when `client_is_beneficiary` is false (`app/Models/GeneralIntake.php`). Guarantee and certificate use those accessors. v2 should define clear “client” vs “beneficiary” labels and test both cases.
8. **Family Gender column prints `relationship`**, not `gender` (`resources/views/report/intake.blade.php`).
9. **Material, psychosocial, and referral values are not printed** on the intake sheet; civil status, disability, and intake-record checkboxes are also omitted.
10. **`processed_by` / `reviewed_by` use `onDelete('cascade')`**, so deleting a user would delete intakes. v2 should not do that; tests should reject user delete when intakes still reference the user, or reassign/restrict.
11. **`CreateGeneralIntake` sets `processed_by` with `auth()->user->id`** (property, not `auth()->id()` / `auth()->user()->id`) in `Pages/CreateGeneralIntake.php`.
12. **Assessment placeholder mismatch.** Form help text and the seeder template use `$amount`; `IntakeService::formatAssessment` replaces `$bill`.
13. **Old dashboard totals have no status filter.** v2 defaults to Approved + Released by approval year until the fund-total decision is made (`TEST_PLAN.md`).

---

## 6. How to use this in tests

- Build intake factories with the field names in §2 (v2 names may change, but every field here needs a mapping).
- For each report in §4, assert the bound fields (and, once decided, either the old hardcoded values or the fixed ones).
- Never load rows from a production or snapshot database into CI. Use factories and obviously fake names, addresses, and amounts only.
