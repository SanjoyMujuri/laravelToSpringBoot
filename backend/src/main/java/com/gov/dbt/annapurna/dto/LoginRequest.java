package com.gov.dbt.annapurna.dto;

import jakarta.validation.constraints.NotBlank;
import lombok.Data;

@Data
public class LoginRequest {

    @NotBlank(message = "Username/Email/Mobile is required")
    private String username;

    @NotBlank(message = "Password is required")
    private String password;
}
