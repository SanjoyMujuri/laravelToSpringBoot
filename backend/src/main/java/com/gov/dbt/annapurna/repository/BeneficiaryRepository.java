package com.gov.dbt.annapurna.repository;

import com.gov.dbt.annapurna.entity.BeneficiaryPersonalDetail;
import org.springframework.data.domain.Page;
import org.springframework.data.domain.Pageable;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;
import org.springframework.stereotype.Repository;

import java.util.List;
import java.util.Optional;

@Repository
public interface BeneficiaryRepository extends JpaRepository<BeneficiaryPersonalDetail, Long> {

    List<BeneficiaryPersonalDetail> findByNextLevelRoleId(Integer nextLevelRoleId);

    Page<BeneficiaryPersonalDetail> findByNextLevelRoleId(Integer nextLevelRoleId, Pageable pageable);

    @Query("SELECT b FROM BeneficiaryPersonalDetail b WHERE b.nextLevelRoleId = :status AND b.createdByDistCode = :distCode")
    Page<BeneficiaryPersonalDetail> findByStatusAndDistrict(@Param("status") Integer status, @Param("distCode") Integer distCode, Pageable pageable);

    @Query("SELECT b FROM BeneficiaryPersonalDetail b WHERE b.nextLevelRoleId = :status AND b.createdByLocalBodyCode = :blockCode")
    Page<BeneficiaryPersonalDetail> findByStatusAndBlock(@Param("status") Integer status, @Param("blockCode") Integer blockCode, Pageable pageable);

    Optional<BeneficiaryPersonalDetail> findByRationCardNo(String rationCardNo);
}
