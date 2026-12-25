<?php
/**
 * The certificate string.
 *
 * One piece of text carries everything the certificate says. Its SHA-256 hash is
 * what gets registered on the blockchain, the same string is put in the QR code,
 * and verification needs nothing else: hash it, read the ID out of it, ask the chain.
 *
 * Nine fields, always in this order, separated by "|":
 *   certificate ID | student name | department | program | batch | student ID | CGPA | graduation year | issue date
 *
 * Example:
 *   VU-2026-00006|Md Tahmid Alam Fida|Computer Science & Engineering|B.Sc. in Computer Science & Engineering|32|231311010|3.55|2026|2026-07-05
 *
 * A "|" or "\" that appears INSIDE a field is escaped with a backslash ("\|" and "\\"),
 * so fields can never run into each other and every string has exactly one meaning.
 */

if (!defined('CERT_STRING_FIELD_COUNT')) define('CERT_STRING_FIELD_COUNT', 9);
// Longest string we will even try to read (the page takes it from a link anyone can edit).
if (!defined('CERT_STRING_MAX_BYTES')) define('CERT_STRING_MAX_BYTES', 1500);

/** True if the text is valid UTF-8 (plain PHP, so no extra extension is needed). */
function certStringIsUtf8(string $value): bool
{
    return preg_match('//u', $value) === 1;
}

/** Escape one field so it can sit between separators. */
function certStringEscape(string $value): string
{
    return str_replace(['\\', '|'], ['\\\\', '\\|'], $value);
}

/** True if the text contains control characters (tabs, line breaks, NUL...). */
function certStringHasControlChars(string $value): bool
{
    return (bool) preg_match('/[\x00-\x1F\x7F]/', $value);
}

/**
 * Tidy a free-text field before it goes into the string: one Unicode form (when PHP's
 * intl extension is available), spaces trimmed, runs of spaces collapsed to one.
 * Returns null if the text is not valid UTF-8 or contains control characters.
 */
function certStringCleanText($value): ?string
{
    $value = trim((string) $value);
    if ($value === '' || !certStringIsUtf8($value) || certStringHasControlChars($value)) {
        return $value === '' ? '' : null;
    }
    if (class_exists('Normalizer')) {
        $normalized = Normalizer::normalize($value, Normalizer::FORM_C);
        if ($normalized !== false) {
            $value = $normalized;
        }
    }
    return preg_replace('/ {2,}/', ' ', $value);
}

/**
 * Build the certificate string from its parts. This is the ONE place the format is defined;
 * issuing, the PDF and the tests all go through it.
 *
 * @param array $f keys: cert_id, name, department, program, batch, student_id, cgpa, grad_year, issue_date
 * @return array ['ok' => true, 'string' => '...']  or  ['ok' => false, 'error' => '...']
 */
function certStringBuild(array $f): array
{
    $fail = static fn(string $m): array => ['ok' => false, 'error' => $m];

    $text = [];
    foreach (['cert_id' => 'Certificate ID', 'name' => 'Student name', 'department' => 'Department',
             'program' => 'Program', 'batch' => 'Batch', 'student_id' => 'Student ID'] as $key => $label) {
        $clean = certStringCleanText($f[$key] ?? '');
        if ($clean === null) {
            return $fail("$label contains characters that cannot be used (line breaks, tabs or invalid text).");
        }
        $text[$key] = $clean;
    }
    foreach (['cert_id' => 'Certificate ID', 'name' => 'Student name', 'program' => 'Program', 'student_id' => 'Student ID'] as $key => $label) {
        if ($text[$key] === '') {
            return $fail("$label is missing.");
        }
    }
    if (strlen($text['cert_id']) > 40) {
        return $fail('Certificate ID is longer than 40 characters.');
    }

    if (!is_numeric($f['cgpa'] ?? null) || (float) $f['cgpa'] < 0 || (float) $f['cgpa'] > 4) {
        return $fail('CGPA must be a number from 0 to 4.');
    }
    $cgpa = number_format((float) $f['cgpa'], 2, '.', '');

    $year = (string) ($f['grad_year'] ?? '');
    if (!preg_match('/^\d{4}$/', $year)) {
        return $fail('Graduation year must be a 4-digit year.');
    }

    $date = (string) ($f['issue_date'] ?? '');
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return $fail('Issue date must be a real date in YYYY-MM-DD form.');
    }

    $fields = [$text['cert_id'], $text['name'], $text['department'], $text['program'],
               $text['batch'], $text['student_id'], $cgpa, $year, $date];

    return ['ok' => true, 'string' => implode('|', array_map('certStringEscape', $fields))];
}

/**
 * Read a certificate string back into its fields, strictly. Returns null for anything that
 * is not exactly a well-formed certificate string (wrong number of fields, bad escape,
 * bad CGPA/year/date, control characters, invalid UTF-8, too long, ...).
 *
 * The string is untrusted input (it comes from a link anyone can edit): a successful parse
 * only means "well-formed", never "genuine" - that is the blockchain's job.
 */
function certStringParse(string $s): ?array
{
    if ($s === '' || strlen($s) > CERT_STRING_MAX_BYTES || !certStringIsUtf8($s) || certStringHasControlChars($s)) {
        return null;
    }

    // Split on every "|" that is not escaped. Working byte by byte is safe in UTF-8: "|" and "\"
    // are plain ASCII and never occur inside a multi-byte character.
    $fields = [];
    $current = '';
    $length = strlen($s);
    for ($i = 0; $i < $length; $i++) {
        $ch = $s[$i];
        if ($ch === '\\') {
            if ($i + 1 >= $length || ($s[$i + 1] !== '\\' && $s[$i + 1] !== '|')) {
                return null;                      // a backslash may only escape "\" or "|"
            }
            $current .= $s[++$i];
        } elseif ($ch === '|') {
            $fields[] = $current;
            $current = '';
        } else {
            $current .= $ch;
        }
    }
    $fields[] = $current;

    if (count($fields) !== CERT_STRING_FIELD_COUNT) {
        return null;
    }
    [$certId, $name, $department, $program, $batch, $studentId, $cgpa, $year, $date] = $fields;

    if ($certId === '' || $name === '' || $program === '' || $studentId === '' || strlen($certId) > 40) {
        return null;
    }
    if (!preg_match('/^[0-4]\.\d{2}$/', $cgpa) || (float) $cgpa > 4) {
        return null;
    }
    if (!preg_match('/^\d{4}$/', $year)) {
        return null;
    }
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return null;
    }

    return [
        'cert_id'    => $certId,
        'name'       => $name,
        'department' => $department,
        'program'    => $program,
        'batch'      => $batch,
        'student_id' => $studentId,
        'cgpa'       => $cgpa,
        'grad_year'  => $year,
        'issue_date' => $date,
    ];
}


/**
 * Short check code printed on the certificate and shown on the verify page: the first 12 hex
 * characters of the SHA-256 of the certificate string, as XXXX-XXXX-XXXX. Any change to any
 * field gives a different code. (It is a reference, not a secret - the real proof is still the
 * full hash on the blockchain.)
 */
function certCheckCode(string $certString): string
{
    return strtoupper(implode('-', str_split(substr(hash('sha256', $certString), 0, 12), 4)));
}

/**
 * Compare details typed in from a paper certificate with the verified fields.
 * Returns key => true (matches) | false (does not match) | null (left blank).
 */
function certCompareFields(array $fields, string $certString, array $typed): array
{
    $norm = static function ($v): string {
        $v = trim((string) $v);
        $v = preg_replace('/\s+/u', ' ', $v) ?? $v;
        return function_exists('mb_strtolower') ? mb_strtolower($v, 'UTF-8') : strtolower($v);
    };
    $out = [];
    foreach (['cert_id', 'name', 'student_id', 'program', 'cgpa', 'grad_year', 'check_code'] as $key) {
        $in = isset($typed[$key]) && is_string($typed[$key]) ? substr($typed[$key], 0, 300) : '';
        if (trim($in) === '') {
            $out[$key] = null;
            continue;
        }
        if ($key === 'check_code') {
            $a = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $in) ?? '');
            $out[$key] = $a === str_replace('-', '', certCheckCode($certString));
        } elseif ($key === 'cgpa') {
            $out[$key] = is_numeric(trim($in)) && number_format((float) trim($in), 2, '.', '') === $fields['cgpa'];
        } else {
            $out[$key] = $norm($in) === $norm($fields[$key]);
        }
    }
    return $out;
}
