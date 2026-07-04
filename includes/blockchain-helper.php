<?php
/**
 * Blockchain Certificate Verification — shared helper
 *
 * Requires: composer require web3p/web3.php
 * (handles ABI encoding/decoding correctly — do not hand-roll keccak/ABI hex)
 *
 * Place this file at: includes/blockchain-helper.php
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Web3\Web3;
use Web3\Contract;

// ─── Configuration ─────────────────────────────────────────────────────────
// Fill these in after deploying CertificateRegistry.sol
define('CHAIN_RPC_URL',       'https://rpc-amoy.polygon.technology'); // free public Polygon Amoy testnet RPC
define('CHAIN_ID',            80002);
define('CONTRACT_ADDRESS',    '0xYOUR_DEPLOYED_CONTRACT_ADDRESS');
define('BLOCK_EXPLORER_URL',  'https://amoy.polygonscan.com');

const CONTRACT_ABI = <<<'JSON'
[
  {
    "inputs": [{"internalType":"bytes32","name":"certHash","type":"bytes32"}],
    "name": "verifyCertificate",
    "outputs": [
      {"internalType":"bool","name":"exists","type":"bool"},
      {"internalType":"bool","name":"revoked","type":"bool"},
      {"internalType":"uint256","name":"issuedAt","type":"uint256"}
    ],
    "stateMutability": "view",
    "type": "function"
  }
]
JSON;

/**
 * Compute the certificate hash from its core data fields.
 * This same computation must be reproduced client-side (JS) when the
 * admin issues the certificate, and server-side here whenever we need
 * to re-verify it against what's on-chain.
 *
 * IMPORTANT: field order and format must never change once certificates
 * have been issued, or existing hashes will stop matching.
 */
function computeCertHash(string $certId, string $studentId, string $programName, string $gradYear, string $studentName): string {
    $raw = strtolower(trim("$certId|$studentId|$programName|$gradYear|$studentName"));
    return '0x' . hash('sha256', $raw);
}

/**
 * Read-only, free, no-wallet-required check against the deployed contract.
 * Returns ['exists' => bool, 'revoked' => bool, 'issuedAt' => int|null, 'error' => string|null]
 */
function verifyOnChain(string $certHash): array {
    try {
        $web3     = new Web3(CHAIN_RPC_URL);
        $eth      = $web3->eth;
        $contract = new Contract($eth->provider, CONTRACT_ABI);

        $result = null;
        $error  = null;

        $contract->at(CONTRACT_ADDRESS)->call('verifyCertificate', $certHash, function ($err, $res) use (&$result, &$error) {
            if ($err !== null) { $error = $err->getMessage(); return; }
            $result = $res;
        });

        if ($error) {
            return ['exists' => false, 'revoked' => false, 'issuedAt' => null, 'error' => $error];
        }
        if (!$result) {
            return ['exists' => false, 'revoked' => false, 'issuedAt' => null, 'error' => 'No response from chain'];
        }

        return [
            'exists'   => (bool)($result['exists'] ?? false),
            'revoked'  => (bool)($result['revoked'] ?? false),
            'issuedAt' => isset($result['issuedAt']) ? (int)$result['issuedAt']->toString() : null,
            'error'    => null,
        ];
    } catch (Throwable $e) {
        error_log('verifyOnChain error: ' . $e->getMessage());
        return ['exists' => false, 'revoked' => false, 'issuedAt' => null, 'error' => 'Could not reach blockchain node.'];
    }
}

/**
 * Free QR code image URL (no API key, no local dependency) encoding a
 * verification link. Used on the admin issue confirmation and on printed
 * certificates.
 */
function certQrUrl(string $certId, int $size = 240): string {
    $verifyUrl = SITE_URL . '/pages/verify.php?cert=' . urlencode($certId);
    return "https://api.qrserver.com/v1/create-qr-code/?size={$size}x{$size}&data=" . urlencode($verifyUrl);
}

function explorerTxUrl(string $txHash): string {
    return BLOCK_EXPLORER_URL . '/tx/' . $txHash;
}
