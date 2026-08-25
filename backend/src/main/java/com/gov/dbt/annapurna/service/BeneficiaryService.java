package com.gov.dbt.annapurna.service;

import com.gov.dbt.annapurna.dto.BeneficiaryRegistrationDto;
import com.gov.dbt.annapurna.entity.BeneficiaryBankDetail;
import com.gov.dbt.annapurna.entity.BeneficiaryContactDetail;
import com.gov.dbt.annapurna.entity.BeneficiaryPersonalDetail;
import com.gov.dbt.annapurna.exception.ApiException;
import com.gov.dbt.annapurna.exception.ResourceNotFoundException;
import com.gov.dbt.annapurna.repository.BeneficiaryRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.data.domain.Page;
import org.springframework.data.domain.PageRequest;
import org.springframework.http.HttpStatus;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

import java.util.Random;

@Service
public class BeneficiaryService {

    @Autowired
    private BeneficiaryRepository beneficiaryRepository;

    @Transactional
    public BeneficiaryPersonalDetail saveOrUpdateBeneficiary(BeneficiaryRegistrationDto dto, Long userId) {
        if (dto.getRationCardNo() != null && dto.getApplicationId() == null) {
            beneficiaryRepository.findByRationCardNo(dto.getRationCardNo()).ifPresent(b -> {
                throw new ApiException(HttpStatus.BAD_REQUEST, "Beneficiary with Ration Card No already exists");
            });
        }

        BeneficiaryPersonalDetail personal;
        if (dto.getApplicationId() != null) {
            personal = beneficiaryRepository.findById(dto.getApplicationId())
                    .orElseThrow(() -> new ResourceNotFoundException("Beneficiary", "applicationId", dto.getApplicationId()));
        } else {
            personal = new BeneficiaryPersonalDetail();
            personal.setApplicationId(System.currentTimeMillis() + new Random().nextInt(1000));
            personal.setCreatedBy(userId);
        }

        personal.setBenFname(dto.getBenFname());
        personal.setBenMname(dto.getBenMname());
        personal.setBenLname(dto.getBenLname());
        personal.setGender(dto.getGender());
        personal.setDob(dto.getDob());
        personal.setAge(dto.getAge());
        personal.setFatherName(dto.getFatherName());
        personal.setMotherName(dto.getMotherName());
        personal.setCaste(dto.getCaste());
        personal.setRationCardNo(dto.getRationCardNo());
        personal.setCreatedByDistCode(dto.getDistrictCode());
        personal.setCreatedByLocalBodyCode(dto.getBlockUlbCode());

        // Status code: 0 = Draft, 10 = Final Submission
        int status = Boolean.TRUE.equals(dto.getIsDraft()) ? 0 : 10;
        personal.setNextLevelRoleId(status);

        // Contact details
        BeneficiaryContactDetail contact = personal.getContact();
        if (contact == null) {
            contact = new BeneficiaryContactDetail();
            contact.setBeneficiary(personal);
            personal.setContact(contact);
        }
        contact.setMobileNo(dto.getMobileNo());
        contact.setEmail(dto.getEmail());
        contact.setDistrictCode(dto.getDistrictCode());
        contact.setBlockUlbCode(dto.getBlockUlbCode());
        contact.setGpWardCode(dto.getGpWardCode());
        contact.setPoliceStation(dto.getPoliceStation());
        contact.setPostOffice(dto.getPostOffice());
        contact.setPincode(dto.getPincode());

        // Bank details
        BeneficiaryBankDetail bank = personal.getBank();
        if (bank == null) {
            bank = new BeneficiaryBankDetail();
            bank.setBeneficiary(personal);
            personal.setBank(bank);
        }
        bank.setBankName(dto.getBankName());
        bank.setBranchName(dto.getBranchName());
        bank.setBankIfsc(dto.getBankIfsc());
        bank.setBankAccountNo(dto.getBankAccountNo());

        return beneficiaryRepository.save(personal);
    }

    public BeneficiaryPersonalDetail getById(Long applicationId) {
        return beneficiaryRepository.findById(applicationId)
                .orElseThrow(() -> new ResourceNotFoundException("Beneficiary", "applicationId", applicationId));
    }

    public Page<BeneficiaryPersonalDetail> getByStatus(Integer status, int page, int size) {
        return beneficiaryRepository.findByNextLevelRoleId(status, PageRequest.of(page, size));
    }
}
