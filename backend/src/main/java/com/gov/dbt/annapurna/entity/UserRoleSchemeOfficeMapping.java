package com.gov.dbt.annapurna.entity;

import jakarta.persistence.*;
import lombok.*;

@Entity
@Table(name = "user_role_scheme_office_mappings")
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class UserRoleSchemeOfficeMapping {

    @Id
    @GeneratedValue(strategy = GenerationType.IDENTITY)
    private Long id;

    @Column(name = "user_id", nullable = false)
    private Long userId;

    @Column(name = "role_id", nullable = false)
    private Long roleId;

    @Column(name = "scheme_id", nullable = false)
    private Long schemeId;

    @Column(name = "office_id")
    private Long officeId;

    @Column(name = "district_code")
    private Integer districtCode;

    @Column(name = "block_ulb_code")
    private Integer blockUlbCode;

    @Column(name = "is_active")
    private Integer isActive = 1;

    @ManyToOne(fetch = FetchType.LAZY)
    @JoinColumn(name = "user_id", insertable = false, updatable = false)
    private User user;

    @ManyToOne(fetch = FetchType.LAZY)
    @JoinColumn(name = "role_id", insertable = false, updatable = false)
    private Role role;
}
