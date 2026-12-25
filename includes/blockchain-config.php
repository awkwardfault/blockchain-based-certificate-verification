<?php
/**
 * Blockchain settings.
 *
 * Everything chain-specific lives in this one file, so moving from the local
 * Ganache chain to a public test network later only means editing the values
 * below (and redeploying the contract to get a new address).
 *
 * IMPORTANT:
 *  - No private key belongs in this file, or anywhere on the server. Writes to
 *    the chain are signed in the admin's browser (MetaMask); PHP only READS.
 *  - If you ever switch to an RPC URL that contains an API key, keep this file
 *    out of GitHub (add it to .gitignore).
 */

// Master switch. Set to false and the site ignores the blockchain completely.
if (!defined('BLOCKCHAIN_ENABLED')) define('BLOCKCHAIN_ENABLED', true);

if (!defined('BLOCKCHAIN_NETWORK_NAME')) define('BLOCKCHAIN_NETWORK_NAME', 'Ganache (local)');
if (!defined('BLOCKCHAIN_CHAIN_ID'))     define('BLOCKCHAIN_CHAIN_ID', 1337);
if (!defined('BLOCKCHAIN_RPC_URL'))      define('BLOCKCHAIN_RPC_URL', 'http://127.0.0.1:7545');

// Name of the network's coin (shown in MetaMask when it adds the network for you).
if (!defined('BLOCKCHAIN_CURRENCY_SYMBOL')) define('BLOCKCHAIN_CURRENCY_SYMBOL', 'ETH');

// Address of the deployed CertificateRegistry contract (copy it from Remix).
if (!defined('BLOCKCHAIN_CONTRACT_ADDRESS')) define('BLOCKCHAIN_CONTRACT_ADDRESS', '0x8FCEfEBEa28bc3Fb1Ce6F1A93f9E46123843c661');

// How long (seconds) to wait for the blockchain node before giving up.
if (!defined('BLOCKCHAIN_RPC_TIMEOUT')) define('BLOCKCHAIN_RPC_TIMEOUT', 8);

// Base URL for transaction links on a block explorer, e.g.
// 'https://sepolia.etherscan.io/tx/'. Leave '' for a local chain (none exists).
if (!defined('BLOCKCHAIN_EXPLORER_TX_URL')) define('BLOCKCHAIN_EXPLORER_TX_URL', '');