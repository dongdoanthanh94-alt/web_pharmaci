package com.pharmacare.controller;

import com.pharmacare.service.AuthService;
import com.pharmacare.dto.request.RegisterRequest;
import com.pharmacare.dto.request.LoginRequest;
import com.pharmacare.dto.response.LoginResponse;
import com.pharmacare.dto.response.RegistrationResponse;
import com.pharmacare.service.RegistrationService;
import jakarta.validation.Valid;
import io.swagger.v3.oas.annotations.Operation;
import io.swagger.v3.oas.annotations.tags.Tag;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RestController;
import org.springframework.beans.factory.annotation.Value;

import java.util.Map;

@RestController
@RequestMapping("/api/auth")
@Tag(name = "Authentication", description = "Xác thực người dùng qua số điện thoại OTP và JWT Bearer Token")
public class AuthController {
    private final AuthService authService;
    private final RegistrationService registrationService;
    private final boolean exposeDevelopmentOtp;

    public AuthController(AuthService authService, RegistrationService registrationService,
                          @Value("${app.auth.expose-otp:false}") boolean exposeDevelopmentOtp) {
        this.authService = authService;
        this.registrationService = registrationService;
        this.exposeDevelopmentOtp = exposeDevelopmentOtp;
    }

    @PostMapping("/register")
    @Operation(summary = "Đăng ký công khai tài khoản khách hàng")
    public ResponseEntity<RegistrationResponse> register(@Valid @RequestBody RegisterRequest request) {
        return ResponseEntity.status(org.springframework.http.HttpStatus.CREATED)
                .body(registrationService.register(request));
    }

    @PostMapping("/login")
    @Operation(summary = "Đăng nhập bằng email và mật khẩu, nhận JWT")
    public ResponseEntity<LoginResponse> login(@Valid @RequestBody LoginRequest request) {
        AuthService.LoginSession session = authService.login(request.email(), request.password());
        return ResponseEntity.ok(new LoginResponse(
                "Bearer",
                session.accessToken(),
                session.expiresIn(),
                session.roles(),
                session.fullName()
        ));
    }

    @PostMapping("/otp/request")
    @Operation(summary = "Gửi mã xác thực OTP 6 số qua SMS")
    public ResponseEntity<Map<String, Object>> requestOtp(@RequestBody Map<String, String> body) {
        String phone = body.get("phone");
        if (phone == null || phone.isBlank()) {
            return ResponseEntity.badRequest().body(Map.of("error", "Số điện thoại không được để trống"));
        }
        String otp = authService.sendOtp(phone);
        Map<String, Object> response = new java.util.HashMap<>();
        response.put("message", "Yêu cầu gửi mã xác thực đã được tiếp nhận.");
        response.put("phone", phone);
        if (exposeDevelopmentOtp) response.put("devOtp", otp);
        return ResponseEntity.ok(response);
    }

    @PostMapping("/otp/verify")
    @Operation(summary = "Xác minh OTP và nhận JWT Bearer Access Token")
    public ResponseEntity<Map<String, Object>> verifyOtp(@RequestBody Map<String, String> body) {
        String phone = body.get("phone");
        String otp = body.get("otp");
        if (phone == null || otp == null) {
            return ResponseEntity.badRequest().body(Map.of("error", "Thiếu số điện thoại hoặc mã OTP"));
        }
        String token = authService.verifyOtpAndIssueToken(phone, otp);
        var user = authService.findActiveUser(phone);
        return ResponseEntity.ok(Map.of(
                "tokenType", "Bearer",
                "accessToken", token,
                "expiresIn", authService.getTokenExpirationSeconds(),
                "roles", user.getRoles().stream().map(com.pharmacare.entity.Role::getCode).toList(),
                "fullName", user.getFullName()
        ));
    }
}
