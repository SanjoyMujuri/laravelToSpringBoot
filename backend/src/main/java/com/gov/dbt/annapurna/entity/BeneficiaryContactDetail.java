package com.gov.dbt.annapurna.entity;

import com.fasterxml.jackson.annotation.JsonIgnore;
import jakarta.persistence.*;
import lombok.*;

@Entity
@Table(name = "beneficiary_contacts", schema = "pension")
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class BeneficiaryContactDetail {

    @Id
    @Column(name = "application_id")
    private Long applicationId;

    @Column(name = "mobile_no")
    private String mobileNo;

    @Column(name = "email")
    private String email;

    @Column(name = "district_code")
    private Integer districtCode;

    @Column(name = "block_ulb_code")
    private Integer blockUlbCode;

    @Column(name = "gp_ward_code")
    private Integer gpWardCode;

    @Column(name = "police_station")
    private String policeStation;

    @Column(name = "post_office")
    private String postOffice;

    @Column(name = "pincode")
    private String pincode;

    @Column(name = "house_premise_no")
    private String housePremiseNo;

    @JsonIgnore
    @OneToOne(fetch = FetchType.LAZY)
    @JoinColumn(name = "application_id")
    @MapsId
    private BeneficiaryPersonalDetail beneficiary;
}
