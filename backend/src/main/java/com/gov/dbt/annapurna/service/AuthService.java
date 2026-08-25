package com.gov.dbt.annapurna.service;

import com.gov.dbt.annapurna.dto.JwtAuthResponse;
import com.gov.dbt.annapurna.dto.LoginRequest;
import com.gov.dbt.annapurna.entity.Role;
import com.gov.dbt.annapurna.entity.User;
import com.gov.dbt.annapurna.entity.UserRoleSchemeOfficeMapping;
import com.gov.dbt.annapurna.repository.RoleRepository;
import com.gov.dbt.annapurna.repository.UserRepository;
import com.gov.dbt.annapurna.repository.UserRoleSchemeOfficeMappingRepository;
import com.gov.dbt.annapurna.security.JwtTokenProvider;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.security.authentication.AuthenticationManager;
import org.springframework.security.authentication.UsernamePasswordAuthenticationToken;
import org.springframework.security.core.Authentication;
import org.springframework.security.core.context.SecurityContextHolder;
import org.springframework.stereotype.Service;

import java.util.List;

@Service
public class AuthService {

    @Autowired
    private AuthenticationManager authenticationManager;

    @Autowired
    private JwtTokenProvider tokenProvider;

    @Autowired
    private UserRepository userRepository;

    @Autowired
    private UserRoleSchemeOfficeMappingRepository mappingRepository;

    @Autowired
    private RoleRepository roleRepository;

    public JwtAuthResponse login(LoginRequest loginRequest) {
        Authentication authentication = authenticationManager.authenticate(
                new UsernamePasswordAuthenticationToken(
                        loginRequest.getUsername(),
                        loginRequest.getPassword()
                )
        );

        SecurityContextHolder.getContext().setAuthentication(authentication);
        String token = tokenProvider.generateToken(authentication);

        User user = userRepository.findByEmailOrMobileNo(loginRequest.getUsername(), loginRequest.getUsername())
                .orElseGet(() -> userRepository.findByName(loginRequest.getUsername()).orElseThrow());

        List<UserRoleSchemeOfficeMapping> mappings = mappingRepository.findByUserIdAndIsActive(user.getId(), 1);
        List<String> roles = mappings.stream()
                .map(m -> roleRepository.findById(m.getRoleId()).map(Role::getName).orElse("USER"))
                .distinct()
                .toList();

        Long officeId = mappings.isEmpty() ? null : mappings.get(0).getOfficeId();
        Integer distCode = mappings.isEmpty() ? null : mappings.get(0).getDistrictCode();
        Integer blockCode = mappings.isEmpty() ? null : mappings.get(0).getBlockUlbCode();

        return JwtAuthResponse.builder()
                .accessToken(token)
                .tokenType("Bearer")
                .userId(user.getId())
                .name(user.getName())
                .email(user.getEmail())
                .roles(roles)
                .officeId(officeId)
                .districtCode(distCode)
                .blockCode(blockCode)
                .build();
    }
}
