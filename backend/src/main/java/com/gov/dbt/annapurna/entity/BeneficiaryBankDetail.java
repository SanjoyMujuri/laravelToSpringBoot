package com.gov.dbt.annapurna.entity;

import com.fasterxml.jackson.annotation.JsonIgnore;
import jakarta.persistence.*;
import lombok.*;

@Entity
@Table(name = "beneficiary_banks", schema = "pension")
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class BeneficiaryBankDetail {

    @Id
    @Column(name = "application_id")
    private Long applicationId;

    @Column(name = "bank_name")
    private String bankName;

    @Column(name = "branch_name")
    private String branchName;

    @Column(name = "bank_code")
    private String bankCode;

    @Column(name = "bank_ifsc")
    private String bankIfsc;

    @Column(name = "bank_account_no")
    private String bankAccountNo;

    @JsonIgnore
    @OneToOne(fetch = FetchType.LAZY)
    @JoinColumn(name = "application_id")
    @MapsId
    private BeneficiaryPersonalDetail beneficiary;
}
