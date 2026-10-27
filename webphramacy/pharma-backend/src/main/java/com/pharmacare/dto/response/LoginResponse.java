package com.pharmacare.dto.response;

import java.util.List;

public record LoginResponse(
        String tokenType,
        String accessToken,
        long expiresIn,
        List<String> roles,
        String fullName
) {
}
