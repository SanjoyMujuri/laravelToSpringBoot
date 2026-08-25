package com.gov.dbt.annapurna.controller;

import com.gov.dbt.annapurna.dto.ApiResponse;
import com.gov.dbt.annapurna.entity.Block;
import com.gov.dbt.annapurna.entity.District;
import com.gov.dbt.annapurna.service.MasterDataService;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.*;

import java.util.List;

@RestController
@RequestMapping("/api/v1/master")
@CrossOrigin
public class MasterDataController {

    @Autowired
    private MasterDataService masterDataService;

    @GetMapping("/districts")
    public ResponseEntity<ApiResponse<List<District>>> getDistricts() {
        List<District> districts = masterDataService.getAllDistricts();
        return ResponseEntity.ok(ApiResponse.success(districts, "Districts list fetched successfully"));
    }

    @GetMapping("/blocks/{districtCode}")
    public ResponseEntity<ApiResponse<List<Block>>> getBlocks(@PathVariable Integer districtCode) {
        List<Block> blocks = masterDataService.getBlocksByDistrict(districtCode);
        return ResponseEntity.ok(ApiResponse.success(blocks, "Blocks list fetched successfully"));
    }
}
