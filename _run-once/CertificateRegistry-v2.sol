// SPDX-License-Identifier: MIT
pragma solidity ^0.8.20;

/**
 * CertificateRegistry
 *
 * Anchors the SHA-256 hash of each certificate's full data string, keyed by
 * certificate ID, and tracks revocation. Only hashes go on-chain.
 *
 * A verifier needs nothing but the certificate string: hash it, read the ID
 * out of it, and call getCertificate / verifyCertificate.
 */
contract CertificateRegistry {
    address public owner;

    struct Certificate {
        bytes32 certificateHash;
        uint256 issueTimestamp;
        uint256 revokeTimestamp;   // 0 = not revoked
        address issuer;            // the wallet that registered it
        bool revoked;
        bool exists;
    }

    mapping(string => Certificate) private certificates;

    event CertificateRegistered(string certificateId, bytes32 certificateHash, uint256 issueTimestamp, address indexed issuer);
    event CertificateRevoked(string certificateId, uint256 revokeTimestamp, address indexed revoker);
    event OwnershipTransferred(address indexed previousOwner, address indexed newOwner);

    modifier onlyOwner() {
        require(msg.sender == owner, "Only admin can perform this action");
        _;
    }

    constructor() {
        owner = msg.sender;
        emit OwnershipTransferred(address(0), msg.sender);
    }

    function registerCertificate(string calldata certificateId, bytes32 certificateHash) external onlyOwner {
        require(bytes(certificateId).length > 0, "Empty certificate ID");
        require(certificateHash != bytes32(0), "Empty certificate hash");
        require(!certificates[certificateId].exists, "Certificate already exists");

        certificates[certificateId] = Certificate({
            certificateHash: certificateHash,
            issueTimestamp: block.timestamp,
            revokeTimestamp: 0,
            issuer: msg.sender,
            revoked: false,
            exists: true
        });

        emit CertificateRegistered(certificateId, certificateHash, block.timestamp, msg.sender);
    }

    /// The chain does the comparison: is this the hash that was registered for this ID?
    function verifyCertificate(string calldata certificateId, bytes32 suppliedHash)
        external
        view
        returns (bool exists, bool hashMatches, bool revoked, uint256 issueTimestamp)
    {
        Certificate storage cert = certificates[certificateId];
        return (cert.exists, cert.exists && cert.certificateHash == suppliedHash, cert.revoked, cert.issueTimestamp);
    }

    /// Everything the chain knows about a certificate, so a verifier can compare the hash itself.
    function getCertificate(string calldata certificateId)
        external
        view
        returns (
            bool exists,
            bytes32 certificateHash,
            bool revoked,
            uint256 issueTimestamp,
            uint256 revokeTimestamp,
            address issuer
        )
    {
        Certificate storage cert = certificates[certificateId];
        return (cert.exists, cert.certificateHash, cert.revoked, cert.issueTimestamp, cert.revokeTimestamp, cert.issuer);
    }

    function revokeCertificate(string calldata certificateId) external onlyOwner {
        require(certificates[certificateId].exists, "Certificate not found");
        require(!certificates[certificateId].revoked, "Already revoked");

        certificates[certificateId].revoked = true;
        certificates[certificateId].revokeTimestamp = block.timestamp;

        emit CertificateRevoked(certificateId, block.timestamp, msg.sender);
    }

    /// Hand the registry to a new wallet (for example if the old key is lost or leaked).
    function transferOwnership(address newOwner) external onlyOwner {
        require(newOwner != address(0), "Zero address");
        emit OwnershipTransferred(owner, newOwner);
        owner = newOwner;
    }
}
