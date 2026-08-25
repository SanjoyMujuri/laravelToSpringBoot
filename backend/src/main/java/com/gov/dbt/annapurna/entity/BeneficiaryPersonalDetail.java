package com.gov.dbt.annapurna.entity;

import jakarta.persistence.*;
import lombok.*;

import java.time.LocalDate;
import java.time.LocalDateTime;

@Entity
@Table(name = "beneficiary_personals", schema = "pension")
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class BeneficiaryPersonalDetail {

    @Id
    @Column(name = "application_id")
    private Long applicationId;

    @Column(name = "beneficiary_id")
    private Long beneficiaryId;

    @Column(name = "scheme_id")
    private Long schemeId;

    @Column(name = "ben_fname")
    private String benFname;

    @Column(name = "ben_mname")
    private String benMname;

    @Column(name = "ben_lname")
    private String benLname;

    private String gender;

    private LocalDate dob;

    private Integer age;

    @Column(name = "father_name")
    private String fatherName;

    @Column(name = "mother_name")
    private String motherName;

    @Column(name = "caste")
    private String caste;

    @Column(name = "ration_card_no")
    private String rationCardNo;

    @Column(name = "created_by_local_body_code")
    private Integer createdByLocalBodyCode;

    @Column(name = "created_by_dist_code")
    private Integer createdByDistCode;

    @Column(name = "next_level_role_id")
    private Integer nextLevelRoleId; // Status code: 0=Draft, 10=Submitted, 18=Verified, 30=Approved, -100=Rejected

    @Column(name = "is_rejected")
    private Integer isRejected = 0;

    @Column(name = "is_approved")
    private Integer isApproved = 0;

    @Column(name = "created_by")
    private Long createdBy;

    @Column(name = "created_at")
    private LocalDateTime createdAt;

    @Column(name = "updated_at")
    private LocalDateTime updatedAt;

    @OneToOne(mappedBy = "beneficiary", cascade = CascadeType.ALL, fetch = FetchType.LAZY)
    private BeneficiaryContactDetail contact;

    @OneToOne(mappedBy = "beneficiary", cascade = CascadeType.ALL, fetch = FetchType.LAZY)
    private BeneficiaryBankDetail bank;

    @PrePersist
    protected void onCreate() {
        createdAt = LocalDateTime.now();
        updatedAt = LocalDateTime.now();
    }

    @PreUpdate
    protected void onUpdate() {
        updatedAt = LocalDateTime.now();
    }
}
