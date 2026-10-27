package com.pharmacare.service;

import com.pharmacare.entity.Role;
import com.pharmacare.entity.User;
import com.pharmacare.repository.UserRepository;
import com.pharmacare.security.JwtTokenProvider;
import org.springframework.security.crypto.password.PasswordEncoder;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;
import org.springframework.http.HttpStatus;
import org.springframework.web.server.ResponseStatusException;

import java.security.SecureRandom;
import java.nio.charset.StandardCharsets;
import java.util.List;
import java.util.Locale;
import java.util.Map;
import java.util.concurrent.ConcurrentHashMap;

@Service
public class AuthService {
    private final UserRepository userRepository;
    private final PasswordEncoder passwordEncoder;
    private final JwtTokenProvider jwtTokenProvider;
    private final String dummyPasswordHash;
    private final SecureRandom secureRandom = new SecureRandom();

    // In-memory OTP storage for rapid verification (backed by Redis or DB in production)
    private final Map<String, OtpRecord> otpStore = new ConcurrentHashMap<>();

    private record OtpRecord(String hashedOtp, long expiresAtMillis, int attempts) {}

    public AuthService(
            UserRepository userRepository,
            PasswordEncoder passwordEncoder,
            JwtTokenProvider jwtTokenProvider) {
        this.userRepository = userRepository;
        this.passwordEncoder = passwordEncoder;
        this.jwtTokenProvider = jwtTokenProvider;
        this.dummyPasswordHash = passwordEncoder.encode("invalid-login-timing-placeholder");
    }

    @Transactional(readOnly = true)
    public LoginSession login(String email, String password) {
        String cleanEmail = email.trim().toLowerCase(Locale.ROOT);
        User user = userRepository.findByEmail(cleanEmail).orElse(null);
        String storedHash = user == null || user.getPasswordHash() == null
                ? dummyPasswordHash
                : user.getPasswordHash();
        boolean passwordTooLong = password.getBytes(StandardCharsets.UTF_8).length > 72;
        boolean passwordMatches = !passwordTooLong && passwordEncoder.matches(password, storedHash);
        if (user == null || user.getPasswordHash() == null || passwordTooLong || !passwordMatches) {
            throw new ResponseStatusException(HttpStatus.UNAUTHORIZED, "Email hoặc mật khẩu không chính xác.");
        }
        if (!"ACTIVE".equals(user.getStatus())) {
            throw new ResponseStatusException(HttpStatus.FORBIDDEN,
                    "Tài khoản chưa được kích hoạt hoặc đang bị khóa.");
        }

        List<String> roleCodes = user.getRoles().stream()
                .map(Role::getCode)
                .toList();
        if (roleCodes.isEmpty()) {
            roleCodes = List.of("CUSTOMER");
        }
        String token = jwtTokenProvider.createToken(user.getPhone(), roleCodes);
        return new LoginSession(token, jwtTokenProvider.getExpirationSeconds(), roleCodes, user.getFullName());
    }

    public record LoginSession(String accessToken, long expiresIn, List<String> roles, String fullName) {}

    public long getTokenExpirationSeconds() {
        return jwtTokenProvider.getExpirationSeconds();
    }

    public String sendOtp(String phone) {
        String cleanPhone = phone.replaceAll("[^0-9+]", "");
        if (!cleanPhone.matches("0[35789][0-9]{8}")) {
            throw new IllegalArgumentException("Số điện thoại di động Việt Nam phải gồm 10 chữ số hợp lệ.");
        }
        int code = 100000 + secureRandom.nextInt(900000);
        String otp = String.valueOf(code);

        String hashed = passwordEncoder.encode(otp);
        long expiresAt = System.currentTimeMillis() + (5 * 60 * 1000); // 5 minutes validity
        otpStore.put(cleanPhone, new OtpRecord(hashed, expiresAt, 0));

        // For local development & demo, we log or return the OTP
        return otp;
    }

    @Transactional
    public String verifyOtpAndIssueToken(String phone, String otp) {
        String cleanPhone = phone.replaceAll("[^0-9+]", "");
        OtpRecord record = otpStore.get(cleanPhone);

        if (!cleanPhone.matches("0[35789][0-9]{8}")) {
            throw new IllegalArgumentException("Số điện thoại di động Việt Nam phải gồm 10 chữ số hợp lệ.");
        }
        if (record == null) {
            throw new IllegalArgumentException("Mã OTP chưa được yêu cầu hoặc đã hết hạn.");
        }
        if (System.currentTimeMillis() > record.expiresAtMillis()) {
            otpStore.remove(cleanPhone);
            throw new IllegalArgumentException("Mã OTP đã hết hiệu lực. Vui lòng lấy mã mới.");
        }
        if (record.attempts() >= 5) {
            otpStore.remove(cleanPhone);
            throw new IllegalArgumentException("Bạn đã nhập sai OTP quá số lần cho phép. Vui lòng yêu cầu mã mới.");
        }
        if (!passwordEncoder.matches(otp, record.hashedOtp())) {
            otpStore.put(cleanPhone, new OtpRecord(record.hashedOtp(), record.expiresAtMillis(), record.attempts() + 1));
            throw new IllegalArgumentException("Mã OTP không chính xác.");
        }
        otpStore.remove(cleanPhone);

        User user = findActiveUser(cleanPhone);

        List<String> roleCodes = user.getRoles().stream()
                .map(Role::getCode)
                .toList();

        if (roleCodes.isEmpty()) {
            roleCodes = List.of("CUSTOMER");
        }

        return jwtTokenProvider.createToken(user.getPhone(), roleCodes);
    }

    @Transactional(readOnly = true)
    public User findActiveUser(String phone) {
        User user = userRepository.findByPhone(phone.replaceAll("[^0-9]", ""))
                .orElseThrow(() -> new IllegalArgumentException("Tài khoản chưa đăng ký."));
        if (!"ACTIVE".equals(user.getStatus())) {
            throw new IllegalArgumentException("Tài khoản chưa được kích hoạt hoặc đang bị khóa.");
        }
        return user;
    }
}
