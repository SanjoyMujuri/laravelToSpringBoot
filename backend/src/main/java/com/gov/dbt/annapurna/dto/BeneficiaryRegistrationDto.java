package com.gov.dbt.annapurna.dto;

import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.NotNull;
import lombok.Data;

import java.time.LocalDate;

@Data
public class BeneficiaryRegistrationDto {

    private Long applicationId;

    @NotBlank(message = "First name is required")
    private String benFname;

    private String benMname;
    private String benLname;

    @NotBlank(message = "Gender is required")
    private String gender;

    private LocalDate dob;
    private Integer age;

    @NotBlank(message = "Father name is required")
    private String fatherName;

    private String motherName;
    private String caste;

    @NotBlank(message = "Ration card number is required")
    private String rationCardNo;

    // Contact details
    @NotBlank(message = "Mobile number is required")
    private String mobileNo;

    private String email;

    @NotNull(message = "District code is required")
    private Integer districtCode;

    @NotNull(message = "Block/ULB code is required")
    private Integer blockUlbCode;

    private Integer gpWardCode;
    private String policeStation;
    private String postOffice;
    private String pincode;

    // Bank details
    @NotBlank(message = "Bank name is required")
    private String bankName;

    @NotBlank(message = "Branch name is required")
    private String branchName;

    @NotBlank(message = "IFSC code is required")
    private String bankIfsc;

    @NotBlank(message = "Bank account number is required")
    private String bankAccountNo;

    // Is draft (0) or final submission (10)
    private Boolean isDraft = false;
}
