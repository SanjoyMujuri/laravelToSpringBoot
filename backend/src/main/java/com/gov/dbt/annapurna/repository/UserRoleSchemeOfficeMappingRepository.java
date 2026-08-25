package com.gov.dbt.annapurna.repository;

import com.gov.dbt.annapurna.entity.UserRoleSchemeOfficeMapping;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface UserRoleSchemeOfficeMappingRepository extends JpaRepository<UserRoleSchemeOfficeMapping, Long> {

    List<UserRoleSchemeOfficeMapping> findByUserIdAndIsActive(Long userId, Integer isActive);

    List<UserRoleSchemeOfficeMapping> findByUserId(Long userId);
}
