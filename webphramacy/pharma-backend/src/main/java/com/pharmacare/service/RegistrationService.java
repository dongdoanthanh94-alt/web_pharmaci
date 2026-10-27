package com.pharmacare.service;

import com.pharmacare.dto.request.RegisterRequest;
import com.pharmacare.dto.request.StaffCreateRequest;
import com.pharmacare.dto.response.RegistrationResponse;
import com.pharmacare.entity.User;
import com.pharmacare.repository.RoleRepository;
import com.pharmacare.repository.UserRepository;
import org.springframework.http.HttpStatus;
import org.springframework.security.crypto.password.PasswordEncoder;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;
import org.springframework.web.server.ResponseStatusException;

import java.nio.charset.StandardCharsets;
import java.util.Locale;

@Service
public class RegistrationService {
    private final UserRepository userRepository;
    private final RoleRepository roleRepository;
    private final PasswordEncoder passwordEncoder;

    public RegistrationService(UserRepository userRepository, RoleRepository roleRepository,
                               PasswordEncoder passwordEncoder) {
        this.userRepository = userRepository;
        this.roleRepository = roleRepository;
        this.passwordEncoder = passwordEncoder;
    }

    @Transactional
    public RegistrationResponse register(RegisterRequest request) {
        if (!"CUSTOMER".equalsIgnoreCase(request.role().trim())) {
            throw new ResponseStatusException(HttpStatus.FORBIDDEN,
                    "Chỉ Admin mới được tạo tài khoản nhân viên.");
        }
        return createAccount(request.fullName(), request.email(), request.phone(), request.password(),
                request.confirmPassword(), "CUSTOMER");
    }

    @Transactional
    public RegistrationResponse createStaff(StaffCreateRequest request) {
        return createAccount(request.fullName(), request.email(), request.phone(), request.password(),
                request.confirmPassword(), "SALES_STAFF");
    }

    private RegistrationResponse createAccount(String fullName, String requestEmail, String requestPhone,
                                               String password, String confirmPassword, String roleCode) {
        String phone = requestPhone.replaceAll("[^0-9]", "");
        String email = requestEmail.trim().toLowerCase(Locale.ROOT);
        if (!phone.matches("0[35789][0-9]{8}")) {
            throw new ResponseStatusException(HttpStatus.BAD_REQUEST,
                    "Số điện thoại di động Việt Nam phải gồm 10 chữ số hợp lệ.");
        }
        if (!password.equals(confirmPassword)) {
            throw new ResponseStatusException(HttpStatus.BAD_REQUEST, "Mật khẩu xác nhận không khớp.");
        }
        if (password.getBytes(StandardCharsets.UTF_8).length > 72) {
            throw new ResponseStatusException(HttpStatus.BAD_REQUEST,
                    "Mật khẩu không được vượt quá 72 byte để bảo đảm tương thích mã hóa.");
        }
        if (userRepository.existsByPhone(phone)) {
            throw new ResponseStatusException(HttpStatus.CONFLICT,
                    "Số điện thoại đã được đăng ký trên hệ thống.");
        }
        if (userRepository.existsByEmail(email)) {
            throw new ResponseStatusException(HttpStatus.CONFLICT,
                    "Email đã được đăng ký trên hệ thống.");
        }
        var role = roleRepository.findByCode(roleCode)
                .orElseThrow(() -> new IllegalStateException("Registration role is missing from the database."));
        userRepository.save(new User(phone, email, fullName.trim(),
                passwordEncoder.encode(password), "ACTIVE", role));
        String message = "CUSTOMER".equals(roleCode)
                ? "Đăng ký thành công. Bạn có thể đăng nhập bằng email và mật khẩu."
                : "Đã tạo tài khoản nhân viên bán hàng.";
        return new RegistrationResponse(phone, roleCode, "ACTIVE", message);
    }
}
