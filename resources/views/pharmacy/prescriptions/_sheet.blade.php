@php
    $patient = $prescription->patient;
    $doctor  = $prescription->doctor;

    $patientAgeDisplay = 'N/A';
    if ($patient?->date_of_birth) {
        $ageYears = (int) \Carbon\Carbon::parse($patient->date_of_birth)->age;
        $patientAgeDisplay = $ageYears . ' ' . ($ageYears === 1 ? 'year' : 'years') . ' old';
    } elseif (! empty($patient?->age)) {
        $patientAgeDisplay = $patient->age . ' years old';
    }

    $rawDoctorName = trim((string) ($doctor?->name ?? 'Attending Physician'));
    $hasDrPrefix   = (bool) preg_match('/^dr\.?\s+/i', $rawDoctorName);
    $hasMdSuffix   = (bool) preg_match('/,?\s*m\.?d\.?$/i', $rawDoctorName);
    $doctorDisplay = ($hasDrPrefix ? '' : 'Dr. ') . $rawDoctorName . ($hasMdSuffix ? '' : ', MD');

    $docNum = (int) ($prescription->doctor_id ?? 1);
    $prcNo  = sprintf('%07d', 1234500 + $docNum);
    $ptrNo  = sprintf('%07d', 1234560 + $docNum);
    $s2No   = sprintf('%05d', 98760 + $docNum);

    $rxNumber = $prescription->prescription_no ?? $prescription->rx_no ?? ('RX-' . str_pad((string) $prescription->id, 6, '0', STR_PAD_LEFT));
    $rxDate   = ($prescription->prescribed_at ?? $prescription->created_at)?->format('F j, Y') ?? now()->format('F j, Y');
@endphp

<div class="rx-paper-sheet">
    {{-- 1. Hospital Header with Caduceus Emblem --}}
    <div class="rx-paper-header">
        <div class="rx-paper-emblem" aria-hidden="true">
            <svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                <circle cx="50" cy="50" r="46" fill="none" stroke="#1b4d89" stroke-width="2.6"/>
                {{-- Top Cross --}}
                <rect x="46.5" y="13" width="7" height="15" rx="1" fill="#1b4d89"/>
                <rect x="42.5" y="17" width="15" height="7" rx="1" fill="#1b4d89"/>
                {{-- Central Staff --}}
                <line x1="50" y1="26" x2="50" y2="87" stroke="#1b4d89" stroke-width="3.2" stroke-linecap="round"/>
                {{-- Left Wing --}}
                <path d="M47 32 C34 27, 21 29, 13 33 C19 37, 27 38, 36 37 C26 40, 20 42, 16 44 C25 46, 36 44, 47 39 Z" fill="#1b4d89" opacity="0.92"/>
                {{-- Right Wing --}}
                <path d="M53 32 C66 27, 79 29, 87 33 C81 37, 73 38, 64 37 C74 40, 80 42, 84 44 C75 46, 64 44, 53 39 Z" fill="#1b4d89" opacity="0.92"/>
                {{-- Intertwining Serpents --}}
                <path d="M41 44 C36 49, 63 53, 58 60 C53 66, 39 68, 43 74 C46 78, 54 80, 50 84" fill="none" stroke="#1b4d89" stroke-width="2.8" stroke-linecap="round"/>
                <path d="M59 44 C64 49, 37 53, 42 60 C47 66, 61 68, 57 74 C54 78, 46 80, 50 84" fill="none" stroke="#1b4d89" stroke-width="2.8" stroke-linecap="round"/>
                <circle cx="40.5" cy="43.5" r="2.3" fill="#1b4d89"/>
                <circle cx="59.5" cy="43.5" r="2.3" fill="#1b4d89"/>
            </svg>
        </div>
        <div class="rx-paper-hospital">
            <div class="rx-paper-hospital-name">DTCS GENERAL HOSPITAL</div>
            <div class="rx-paper-hospital-addr">123 Health Avenue, Medical City, Metro Manila</div>
            <div class="rx-paper-hospital-tel">Tel. No.: (02) 8123-4567</div>
        </div>
        <div class="rx-paper-header-spacer" aria-hidden="true"></div>
    </div>

    <hr class="rx-paper-rule">

    {{-- 2. Prescription Number & Date Row --}}
    <div class="rx-paper-meta-row">
        <div><strong>Prescription No.:</strong> {{ $rxNumber }}</div>
        <div><strong>Date:</strong> {{ $rxDate }}</div>
    </div>

    <table class="rx-paper-patient-table">
        <tbody>
            <tr>
                <td class="rx-pt-label">Patient Name</td>
                <td class="rx-pt-colon">:</td>
                <td class="rx-pt-val">{{ $patient?->full_name ?? 'Unknown' }}</td>
            </tr>
            <tr>
                <td class="rx-pt-label">Age</td>
                <td class="rx-pt-colon">:</td>
                <td class="rx-pt-val">{{ $patientAgeDisplay }}</td>
            </tr>
            <tr>
                <td class="rx-pt-label">Sex</td>
                <td class="rx-pt-colon">:</td>
                <td class="rx-pt-val">{{ $patient?->gender ? ucfirst($patient->gender) : 'N/A' }}</td>
            </tr>
            <tr>
                <td class="rx-pt-label">Phone Number</td>
                <td class="rx-pt-colon">:</td>
                <td class="rx-pt-val">{{ $patient?->phone ?: 'N/A' }}</td>
            </tr>
            @if($patient && strcasecmp((string) ($patient->admission_status ?? ''), 'Discharged') !== 0 && $patient->discharged_at === null && strcasecmp((string) ($patient->patient_type ?? 'Outpatient'), 'Inpatient') === 0 && ($patient->ward || $patient->bed_number))
            <tr>
                <td class="rx-pt-label">Ward / Bed</td>
                <td class="rx-pt-colon">:</td>
                <td class="rx-pt-val">{{ trim(($patient->ward ?? '') . ($patient->bed_number ? ' · ' . $patient->bed_number : '')) }}</td>
            </tr>
            @endif
        </tbody>
    </table>

    <hr class="rx-paper-rule">

    {{-- 4. Rx Medication Section --}}
    <div class="rx-paper-rx-heading">
        <span class="rx-paper-rx-symbol" aria-hidden="true">&#8478;</span>
        <span class="rx-paper-rx-title">MEDICATION</span>
    </div>

    <div class="rx-paper-med-list">
        @forelse($prescription->items as $idx => $item)
            @php
                $medName = trim((string) ($item->medication_name ?? $item->medicine_name ?? 'Medication'));
                $dosage  = trim((string) ($item->dosage ?? ''));
                $route   = trim((string) ($item->route ?? ''));
                $freq    = trim((string) ($item->frequency ?? ''));
                $dur     = trim((string) ($item->duration ?? ''));
                $instr   = trim((string) ($item->instructions ?? ''));
                $qty     = (int) ($item->quantity ?? 0);

                // Infer friendly dispensing unit label from medication name
                $lowerName = strtolower($medName);
                $unitLabel = match (true) {
                    str_contains($lowerName, 'capsule') || str_contains($lowerName, 'cap') => $qty === 1 ? 'capsule' : 'capsules',
                    str_contains($lowerName, 'tablet')  || str_contains($lowerName, 'tab') => $qty === 1 ? 'tablet' : 'tablets',
                    str_contains($lowerName, 'syrup')   || str_contains($lowerName, 'suspension') => $qty === 1 ? 'bottle' : 'bottles',
                    str_contains($lowerName, 'vial')    => $qty === 1 ? 'vial' : 'vials',
                    str_contains($lowerName, 'ampoule') || str_contains($lowerName, 'amp') => $qty === 1 ? 'ampoule' : 'ampoules',
                    str_contains($lowerName, 'sachet')  => $qty === 1 ? 'sachet' : 'sachets',
                    str_contains($lowerName, 'drop')    => $qty === 1 ? 'bottle' : 'bottles',
                    str_contains($lowerName, 'cream')   || str_contains($lowerName, 'ointment') => $qty === 1 ? 'tube' : 'tubes',
                    str_contains($lowerName, 'nebule')  => $qty === 1 ? 'nebule' : 'nebules',
                    default => $qty === 1 ? 'unit' : 'units',
                };

                // Build natural clinical Sig line
                $routePhrase = match (strtolower($route)) {
                    'oral', 'po' => 'by mouth',
                    ''           => '',
                    default      => '(' . $route . ')',
                };

                if ($instr !== '') {
                    $sigText = $instr;
                    if ($freq !== '' && stripos($sigText, $freq) === false) {
                        $sigText = rtrim($sigText, '.') . ', ' . $freq;
                    }
                    if ($dur !== '' && stripos($sigText, $dur) === false) {
                        $sigText = rtrim($sigText, '.') . ' for ' . $dur;
                    }
                    $sigText = rtrim($sigText, '.') . '.';
                } else {
                    $parts = [];
                    if ($dosage !== '') {
                        $parts[] = preg_match('/^take\b/i', $dosage) ? $dosage : ('Take ' . $dosage);
                    }
                    if ($routePhrase !== '') {
                        $parts[] = $routePhrase;
                    }
                    if ($freq !== '') {
                        $parts[] = $freq;
                    }
                    if ($dur !== '') {
                        $parts[] = preg_match('/^for\b/i', $dur) ? $dur : ('for ' . $dur);
                    }
                    $sigText = count($parts) > 0 ? (implode(' ', $parts) . '.') : 'Take as directed by physician.';
                }
            @endphp

            <div class="rx-paper-med-item">
                <div class="rx-paper-med-name">{{ $idx + 1 }}. {{ $medName }}</div>
                <div class="rx-paper-med-sig">
                    <span class="rx-paper-sig-label">Sig:</span>
                    <span>{{ $sigText }}</span>
                </div>
                <div class="rx-paper-med-qty">
                    <em>Quantity:</em> {{ $qty }} {{ $unitLabel }}
                </div>
            </div>
        @empty
            <div class="rx-paper-med-item" style="color: #666; font-style: italic;">
                No medication items specified in this prescription.
            </div>
        @endforelse
    </div>

    {{-- 5. Physician Signature Block --}}
    <div class="rx-paper-sig-wrap">
        <div class="rx-paper-sig-block">
            <div class="rx-paper-sig-space"></div>
            <div class="rx-paper-sig-line"></div>
            <div class="rx-paper-doc-name">{{ $doctorDisplay }}</div>
            <div class="rx-paper-doc-role">Attending Physician</div>
            <div class="rx-paper-doc-creds">
                <div>PRC License No.: {{ $prcNo }}</div>
                <div>PTR No.: {{ $ptrNo }}</div>
                <div>S2 No.: {{ $s2No }} (if applicable)</div>
            </div>
        </div>
    </div>

    {{-- 7. Legal Footer --}}
    <hr class="rx-paper-rule rx-paper-rule-footer">
    <div class="rx-paper-footer">
        For authorized pharmacy dispensing. Validity and required prescription<br>
        particulars must comply with applicable regulations.
    </div>
</div>
