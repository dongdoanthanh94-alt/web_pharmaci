package com.pharmacare.dto.response;

import com.pharmacare.entity.User;

import java.time.Instant;
import java.util.List;

public record AdminUserResponse(Long id, String phone, String email, String fullName, String status,
                                Instant createdAt, List<String> roles) {
    public static AdminUserResponse from(User user) {
        return new AdminUserResponse(user.getId(), user.getPhone(), user.getEmail(), user.getFullName(),
                user.getStatus(), user.getCreatedAt(),
                user.getRoles().stream().map(role -> role.getCode()).sorted().toList());
    }
}
