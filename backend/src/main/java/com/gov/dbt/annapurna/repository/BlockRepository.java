package com.gov.dbt.annapurna.repository;

import com.gov.dbt.annapurna.entity.Block;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface BlockRepository extends JpaRepository<Block, Integer> {
    List<Block> findByDistrictCode(Integer districtCode);
}
