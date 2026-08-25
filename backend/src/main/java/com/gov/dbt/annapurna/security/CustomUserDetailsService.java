package com.gov.dbt.annapurna.security;

import com.gov.dbt.annapurna.entity.Role;
import com.gov.dbt.annapurna.entity.User;
import com.gov.dbt.annapurna.entity.UserRoleSchemeOfficeMapping;
import com.gov.dbt.annapurna.repository.RoleRepository;
import com.gov.dbt.annapurna.repository.UserRepository;
import com.gov.dbt.annapurna.repository.UserRoleSchemeOfficeMappingRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.security.core.userdetails.UserDetails;
import org.springframework.security.core.userdetails.UserDetailsService;
import org.springframework.security.core.userdetails.UsernameNotFoundException;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.util.List;
import java.util.stream.Collectors;

@Service
public class CustomUserDetailsService implements UserDetailsService {

    @Autowired
    private UserRepository userRepository;

    @Autowired
    private UserRoleSchemeOfficeMappingRepository mappingRepository;

    @Autowired
    private RoleRepository roleRepository;

    @Override
    @Transactional
    public UserDetails loadUserByUsername(String username) throws UsernameNotFoundException {
        User user = userRepository.findByEmailOrMobileNo(username, username)
                .orElseGet(() -> userRepository.findByName(username)
                        .orElseThrow(() -> new UsernameNotFoundException("User not found with username/email/mobile: " + username)));

        List<UserRoleSchemeOfficeMapping> mappings = mappingRepository.findByUserIdAndIsActive(user.getId(), 1);
        List<String> roleNames = mappings.stream()
                .map(m -> roleRepository.findById(m.getRoleId()).map(Role::getName).orElse("USER"))
                .collect(Collectors.toList());

        if (roleNames.isEmpty()) {
            roleNames = List.of("USER");
        }

        return UserPrincipal.create(user, roleNames);
    }
}
