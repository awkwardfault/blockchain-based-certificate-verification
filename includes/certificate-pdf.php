<?php
/**
 * Certificate PDF rendering — shared helper
 *
 * Requires: composer require dompdf/dompdf
 * Run `composer install` in the project root before using this.
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/cert-string.php';

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * The link a QR code opens: the verify page, carrying the whole certificate string.
 * Anyone can verify from this link alone - no database lookup is needed.
 */
function certVerifyUrl(string $certString): string
{
    return rtrim(SITE_URL, '/') . '/pages/verify.php?s=' . rawurlencode($certString);
}

/**
 * The QR code image, drawn right here on the server (no outside website is contacted, so the
 * student's details never leave this machine). Returned as a PNG data URI for the PDF.
 * Needs: composer require chillerlan/php-qrcode  (and the php gd + mbstring extensions).
 */
function certQrDataUri(string $certString): string
{
    if (!class_exists(\chillerlan\QRCode\QRCode::class)) {
        throw new RuntimeException('QR library missing: run "composer require chillerlan/php-qrcode" in the project folder.');
    }
    $options = new \chillerlan\QRCode\QROptions([
        'version'         => \chillerlan\QRCode\QRCode::VERSION_AUTO,
        'eccLevel'        => \chillerlan\QRCode\Common\EccLevel::M,
        'outputType'      => \chillerlan\QRCode\Output\QROutputInterface::GDIMAGE_PNG,
        'outputBase64'    => true,
        'scale'           => 8,
        'quietzoneSize'   => 2,
        'imageTransparent' => false,
    ]);
    return (new \chillerlan\QRCode\QRCode($options))->render(certVerifyUrl($certString));
}

/**
 * Look up a certificate's stored string (and status/hash) by its ID, for pages where a
 * visitor typed only an ID. Returns null if there is no such row.
 */
function getCertificateStringRow(string $certId): ?array
{
    return db_one("SELECT cert_id, status, cert_hash, verify_code FROM certificates WHERE cert_id = ?", [$certId]);
}

/**
 * Build the certificate HTML markup used for the PDF.
 * Kept separate from rendering so it's easy to preview/tweak.
 */
function buildCertificateHtml(string $certString): string
{
    // Everything printed comes from the certificate string itself - the same text that was
    // hashed and registered on the blockchain - so the paper can never say something the
    // hash does not cover.
    $f = certStringParse($certString);
    if ($f === null) {
        throw new InvalidArgumentException('The certificate string is not readable.');
    }
    $studentName = h($f['name']);
    $certId = h($f['cert_id']);
    $checkCode = h(certCheckCode($certString));
    $program = h($f['program']);
    $department = h($f['department'] !== '' ? $f['department'] : '—');
    $regNo = h($f['student_id']);
    $batch = h($f['batch'] !== '' ? $f['batch'] : '—');
    $cgpa = h($f['cgpa']);
    $gradYear = h($f['grad_year']);
    $issuedTs = strtotime($f['issue_date'] . ' 12:00:00');
    $issuedOn = h(date('F j, Y', $issuedTs));
    $qrUrl = h(certQrDataUri($certString));
    $siteName = h(SITE_NAME);
    $siteTagline = h(SITE_TAGLINE);
    $foundedYear = h(defined('FOUNDED_YEAR') ? FOUNDED_YEAR : '2010');

    // Signatory details — edit here if these change.
    $registrarLabel = 'REGISTRAR';
    $vcName = 'K. I. Molla';
    $vcTitle = 'VICE CHANCELLOR';
    $vcFullName = 'Prof. Md. Khademul Islam Molla, PhD';
    $sealYear = h(date('Y', $issuedTs));
    $conferredDay = h(date('jS \d\a\y \o\f F, Y', $issuedTs));
    $verifyDomain = h(parse_url(SITE_URL, PHP_URL_HOST) ?: 'verify.vu.edu.bd');

    // Real university logo — auto-detect by filename pattern. GLOB_BRACE isn't
    // reliably supported on Windows PHP builds, so check each extension separately.
    $logoDir = __DIR__ . '/../assets/images/';
    $logoCandidates = array_merge(
        glob($logoDir . '*varendra*logo*.png') ?: [],
        glob($logoDir . '*varendra*logo*.jpg') ?: [],
        glob($logoDir . '*varendra*logo*.jpeg') ?: []
    );

    // Embed as a base64 data URI rather than referencing the filesystem path —
    // dompdf's chroot security setting can silently refuse local file paths
    // even when the file genuinely exists, whereas a data URI always works.
    $logoPath = '';
    if ($logoCandidates) {
        $logoFile = realpath($logoCandidates[0]);
        $logoData = @file_get_contents($logoFile);
        if ($logoData !== false) {
            $ext = strtolower(pathinfo($logoFile, PATHINFO_EXTENSION));
            $mime = $ext === 'png' ? 'image/png' : 'image/jpeg';
            $logoPath = 'data:' . $mime . ';base64,' . base64_encode($logoData);
        }
    }

    $watermarkHtml = $logoPath ? "<img src=\"{$logoPath}\" class=\"watermark\">" : '';
    $headerLogoHtml = $logoPath
        ? "<td><img src=\"{$logoPath}\" width=\"42\" height=\"42\" style=\"display:block;\"></td>"
        : '';

    return <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 0; size: A4 landscape; }
    * { box-sizing: border-box; }
    body {
        font-family: 'DejaVu Serif', serif;
        margin: 0;
        padding: 0;
        color: #1E293B;
    }
    .outer-border {
        border: 1.5px solid #B8935F;
        padding: 6px;
    }
    .inner-border {
        border: 1.5px solid #1E3A5F;
        padding: 42px 55px 26px 55px;
        height: 654px;   /* fixed, so the frame is the same size on every certificate */
        text-align: center;
        position: relative;
    }

    /* Header */
    .header-row { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .header-row td { vertical-align: middle; padding: 0; }
    .watermark {
        position: absolute; top: 46%; left: 50%; width: 260px; height: 260px;
        margin-left: -130px; margin-top: -130px; opacity: 0.06; z-index: 0;
    }
    .cert-content { position: relative; z-index: 1; }
    .header-text { padding-left: 12px; text-align: left; }
    .site-name { font-size: 21px; font-weight: bold; color: #1E3A5F; font-family: 'DejaVu Serif', serif; }
    .site-tagline { font-size: 8.5px; letter-spacing: 2px; color: #6B7280; margin-top: 2px; }

    .hr-short { width: 70px; height: 1px; background: #B8935F; margin: 12px auto 16px auto; }

    .cert-title { font-size: 27px; font-weight: bold; color: #1E3A5F; letter-spacing: 1px; }
    .cert-subtitle { font-size: 9px; letter-spacing: 3px; color: #9CA3AF; margin-top: 4px; margin-bottom: 30px; }

    .certify-line { font-size: 11px; font-style: italic; color: #4B5563; margin-bottom: 8px; }
    .student-name { font-size: 34px; font-weight: bold; color: #1E3A5F; font-family: 'DejaVu Serif', serif;
                     margin-bottom: 10px; }
    .hr-under-name { width: 240px; height: 1px; background: #D1D5DB; margin: 0 auto 22px auto; }

    .fulfilled-line { font-size: 11px; color: #374151; margin-bottom: 6px; }
    .degree-name { font-size: 13px; font-weight: bold; color: #1E3A5F; margin-bottom: 10px; }
    .rights-line { font-size: 10px; color: #6B7280; margin-bottom: 16px; }
    .conferred-line { font-size: 9.5px; font-style: italic; color: #6B7280; margin-bottom: 8px; }
    .diamond {
        width: 6px; height: 6px; background: #B8935F; margin: 0 auto 26px auto;
        transform: rotate(45deg);
    }

    /* Footer */
    .footer-table { width: 100%; border-collapse: collapse; margin-top: 4px; }
    .footer-table td { vertical-align: bottom; padding: 0; }
    .foot-left { width: 30%; text-align: left; }
    .foot-mid { width: 20%; text-align: center; }
    .foot-right { width: 50%; text-align: right; }

    .sig-line { width: 130px; height: 1px; background: #9CA3AF; margin-bottom: 4px; }
    .sig-label { font-size: 8px; letter-spacing: 1.5px; color: #9CA3AF; }

    .seal { width: 71px; height: 51px; /* + 20px padding-top + 1.5px borders = a 74px circle (dompdf ignores box-sizing) */ border: 1.5px solid #B8935F; border-radius: 50%;
            display: inline-block; text-align: center; padding-top: 20px; }
    .seal-year { font-size: 13px; font-weight: bold; color: #1E3A5F; font-family: 'DejaVu Serif', serif; }
    .seal-label { font-size: 6px; letter-spacing: 1px; color: #9CA3AF; }

    .vc-name { font-size: 15px; font-weight: bold; color: #1E3A5F; font-family: 'DejaVu Serif', serif; }
    .vc-title { font-size: 8px; letter-spacing: 1.5px; color: #9CA3AF; }
    .vc-fullname { font-size: 8px; font-weight: bold; color: #4B5563; }
    .qr-cert-id { font-size: 8px; font-weight: bold; color: #1E3A5F; }
    .qr-domain { font-size: 6.5px; color: #9CA3AF; }
</style>
</head>
<body>
<table style="width:100%; border-collapse:collapse;">
<tr>
<!--
    Fixed layout: the page is 793.7px tall. The cell adds 26px above and below, and the frame
    (borders and padding 86px + inner height 654px) is 740px tall, so the gold frame sits
    exactly 26px from every edge of the page. (dompdf ignores box-sizing: height means content
    height, so the numbers above already account for borders and padding.)
-->
<td style="padding: 26px; text-align:center;">
<div class="outer-border">
    <div class="inner-border">
        {$watermarkHtml}
        <div class="cert-content">

        <table class="header-row" align="center" style="width: auto; margin: 0 auto 6px auto;">
            <tr>
                {$headerLogoHtml}
                <td class="header-text">
                    <div class="site-name">{$siteName}</div>
                    <div class="site-tagline">EST. {$foundedYear} &nbsp;&bull;&nbsp; RAJSHAHI, BANGLADESH</div>
                </td>
            </tr>
        </table>

        <div class="hr-short"></div>

        <div class="cert-title">CERTIFICATE OF GRADUATION</div>
        <div class="cert-subtitle">BLOCKCHAIN-VERIFIED ACADEMIC CREDENTIAL</div>

        <div class="certify-line">This is to certify that</div>
        <div class="student-name">{$studentName}</div>
        <div class="hr-under-name"></div>

        <div class="fulfilled-line">has successfully fulfilled all academic requirements for the degree of</div>
        <div class="degree-name">{$program}</div>
        <div class="rights-line">and is hereby conferred this degree with all rights, privileges, and honors pertaining thereto.</div>

        <div class="conferred-line">Conferred this {$conferredDay} &nbsp;&middot;&nbsp; CGPA {$cgpa} &nbsp;&middot;&nbsp; Certificate ID {$certId} &nbsp;&middot;&nbsp; Check code {$checkCode}</div>
        <div class="diamond"></div>
        <div style="height:64px"></div>

        <table class="footer-table">
            <tr>
                <td class="foot-left">
                    <div class="sig-line"></div>
                    <div class="sig-label">{$registrarLabel}</div>
                </td>
                <td class="foot-mid">
                    <div class="seal">
                        <div class="seal-year">{$sealYear}</div>
                        <div class="seal-label">OFFICIAL SEAL</div>
                    </div>
                </td>
                <td class="foot-right">
                    <table style="width:100%; border-collapse:collapse;">
                        <tr>
                            <td style="text-align:right; vertical-align:bottom; padding-right:14px;">
                                <div class="vc-name">{$vcName}</div>
                                <div class="vc-title">{$vcTitle}</div>
                                <div class="vc-fullname">{$vcFullName}</div>
                            </td>
                            <td style="text-align:right; vertical-align:bottom; width:110px;">
                                <img src="{$qrUrl}" width="100" height="100"><br>
                                <span class="qr-cert-id">{$certId}</span><br>
                                <span class="qr-domain">{$verifyDomain}</span>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        </div>
    </div>
</div>
</td>
</tr>
</table>
</body>
</html>
HTML;
}

/**
 * Render and stream a certificate as a PDF download.
 * Ends the request (exit) after streaming — call this last.
 */
function streamCertificatePdf(string $certString): void
{
    $options = new Options();
    $options->set('isRemoteEnabled', false); // everything (logo, QR) is embedded; nothing is fetched from the web

    $dompdf = new Dompdf($options);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->loadHtml(buildCertificateHtml($certString));
    $dompdf->render();

    $parsed = certStringParse($certString);
    $filename = 'Certificate-' . preg_replace('/[^A-Za-z0-9_-]/', '', $parsed['cert_id'] ?? 'certificate') . '.pdf';
    $dompdf->stream($filename, ['Attachment' => true]);
    exit;
}
