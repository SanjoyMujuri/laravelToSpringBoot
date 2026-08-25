package com.gov.dbt.annapurna.entity;

import jakarta.persistence.*;
import lombok.*;

@Entity
@Table(name = "m_district")
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class District {

    @Id
    @Column(name = "district_code")
    private Integer districtCode;

    @Column(name = "district_name")
    private String districtName;

    @Column(name = "state_code")
    private Integer stateCode;
}
