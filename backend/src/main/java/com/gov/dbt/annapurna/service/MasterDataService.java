package com.gov.dbt.annapurna.service;

import com.gov.dbt.annapurna.entity.Block;
import com.gov.dbt.annapurna.entity.District;
import com.gov.dbt.annapurna.repository.BlockRepository;
import com.gov.dbt.annapurna.repository.DistrictRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.stereotype.Service;

import java.util.List;

@Service
public class MasterDataService {

    @Autowired
    private DistrictRepository districtRepository;

    @Autowired
    private BlockRepository blockRepository;

    public List<District> getAllDistricts() {
        return districtRepository.findAll();
    }

    public List<Block> getBlocksByDistrict(Integer districtCode) {
        return blockRepository.findByDistrictCode(districtCode);
    }
}
