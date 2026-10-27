package com.pharmacare.dto.request;

import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.Email;
import jakarta.validation.constraints.Pattern;
import jakarta.validation.constraints.Size;

public record RegisterRequest(
        @NotBlank @Size(max = 150) String fullName,
        @NotBlank @Email @Size(max = 254) String email,
        @NotBlank @Pattern(regexp = "0[35789][0-9]{8}", message = "Số điện thoại di động Việt Nam phải gồm 10 chữ số hợp lệ.")
        String phone,
        @NotBlank @Size(min = 6, max = 72, message = "Mật khẩu phải có từ 6 đến 72 ký tự.")
        String password,
        @NotBlank String confirmPassword,
        @NotBlank String role
) {
}
