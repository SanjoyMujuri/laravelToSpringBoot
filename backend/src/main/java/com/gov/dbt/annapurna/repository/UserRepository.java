package com.gov.dbt.annapurna.repository;

import com.gov.dbt.annapurna.entity.User;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.stereotype.Repository;

import java.util.Optional;

@Repository
public interface UserRepository extends JpaRepository<User, Long> {

    Optional<User> findByEmail(String email);

    Optional<User> findByName(String name);

    Optional<User> findByEmailOrMobileNo(String email, String mobileNo);

    Boolean existsByEmail(String email);
}
