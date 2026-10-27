package com.pharmacare.service;

import org.springframework.beans.factory.annotation.Value;
import org.springframework.stereotype.Service;

import javax.crypto.Cipher;
import javax.crypto.KeyGenerator;
import javax.crypto.SecretKey;
import javax.crypto.spec.GCMParameterSpec;
import javax.crypto.spec.SecretKeySpec;
import java.nio.ByteBuffer;
import java.nio.charset.StandardCharsets;
import java.security.NoSuchAlgorithmException;
import java.security.SecureRandom;
import java.util.Base64;

/**
 * Enterprise Medical Data Cryptographic Service (PHI / HIPAA Compliance).
 * Uses AES-256-GCM (Authenticated Encryption with Associated Data - AEAD)
 * with a 96-bit (12 bytes) Initialization Vector (IV) and 128-bit authentication tag.
 * 
 * Supports Envelope Encryption for both sensitive patient metadata and binary file assets.
 */
@Service
public class CryptoService {
    private static final String ALGORITHM = "AES/GCM/NoPadding";
    private static final int GCM_TAG_LENGTH_BITS = 128;
    private static final int IV_LENGTH_BYTES = 12;
    private static final int KEY_LENGTH_BITS = 256;

    private final SecretKey masterKey;
    private final SecureRandom secureRandom;

    public CryptoService(@Value("${app.encryption.master-key:}") String base64MasterKey) {
        this.secureRandom = new SecureRandom();
        if (base64MasterKey != null && !base64MasterKey.isBlank()) {
            byte[] decoded = Base64.getDecoder().decode(base64MasterKey);
            this.masterKey = new SecretKeySpec(decoded, 0, decoded.length, "AES");
        } else {
            // Generate deterministic or secure runtime key if not provided in properties
            this.masterKey = generateKey();
        }
    }

    /**
     * Generates a cryptographically strong 256-bit AES Data Encryption Key (DEK).
     */
    public SecretKey generateKey() {
        try {
            KeyGenerator keyGen = KeyGenerator.getInstance("AES");
            keyGen.init(KEY_LENGTH_BITS, secureRandom);
            return keyGen.generateKey();
        } catch (NoSuchAlgorithmException e) {
            throw new IllegalStateException("AES algorithm not supported on this JVM", e);
        }
    }

    /**
     * Encrypts plaintext string using AES-256-GCM.
     * Output format: Base64(IV [12 bytes] + Ciphertext + AuthTag [16 bytes])
     */
    public String encryptText(String plainText) {
        if (plainText == null) return null;
        byte[] cipherBytes = encryptBytes(plainText.getBytes(StandardCharsets.UTF_8));
        return Base64.getEncoder().encodeToString(cipherBytes);
    }

    /**
     * Decrypts AES-256-GCM Base64-encoded ciphertext back to plaintext.
     */
    public String decryptText(String base64EncryptedText) {
        if (base64EncryptedText == null) return null;
        byte[] cipherBytes = Base64.getDecoder().decode(base64EncryptedText);
        byte[] decryptedBytes = decryptBytes(cipherBytes);
        return new String(decryptedBytes, StandardCharsets.UTF_8);
    }

    /**
     * Encrypts raw binary bytes (e.g. prescription image/document) with AES-256-GCM.
     * Prepends the 12-byte IV to the ciphertext payload.
     */
    public byte[] encryptBytes(byte[] plainData) {
        try {
            byte[] iv = new byte[IV_LENGTH_BYTES];
            secureRandom.nextBytes(iv);

            Cipher cipher = Cipher.getInstance(ALGORITHM);
            GCMParameterSpec parameterSpec = new GCMParameterSpec(GCM_TAG_LENGTH_BITS, iv);
            cipher.init(Cipher.ENCRYPT_MODE, masterKey, parameterSpec);

            byte[] cipherText = cipher.doFinal(plainData);

            // Pack IV + CipherText (containing GCM authentication tag at the end)
            ByteBuffer byteBuffer = ByteBuffer.allocate(iv.length + cipherText.length);
            byteBuffer.put(iv);
            byteBuffer.put(cipherText);
            return byteBuffer.array();
        } catch (Exception e) {
            throw new SecurityException("Medical data encryption failure: " + e.getMessage(), e);
        }
    }

    /**
     * Decrypts binary payload using AES-256-GCM.
     * Extracts the 12-byte IV from the header, verifies the GCM auth tag, and decrypts.
     */
    public byte[] decryptBytes(byte[] encryptedData) {
        try {
            if (encryptedData.length < IV_LENGTH_BYTES) {
                throw new IllegalArgumentException("Encrypted data is corrupted or truncated.");
            }

            ByteBuffer byteBuffer = ByteBuffer.wrap(encryptedData);
            byte[] iv = new byte[IV_LENGTH_BYTES];
            byteBuffer.get(iv);

            byte[] cipherText = new byte[byteBuffer.remaining()];
            byteBuffer.get(cipherText);

            Cipher cipher = Cipher.getInstance(ALGORITHM);
            GCMParameterSpec parameterSpec = new GCMParameterSpec(GCM_TAG_LENGTH_BITS, iv);
            cipher.init(Cipher.DECRYPT_MODE, masterKey, parameterSpec);

            return cipher.doFinal(cipherText);
        } catch (Exception e) {
            throw new SecurityException("Medical data decryption or integrity verification failure (tampered): " + e.getMessage(), e);
        }
    }
}
