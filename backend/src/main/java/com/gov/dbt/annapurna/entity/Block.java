package com.gov.dbt.annapurna.entity;

import jakarta.persistence.*;
import lombok.*;

@Entity
@Table(name = "m_block")
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class Block {

    @Id
    @Column(name = "block_code")
    private Integer blockCode;

    @Column(name = "block_name")
    private String blockName;

    @Column(name = "district_code")
    private Integer districtCode;
}
