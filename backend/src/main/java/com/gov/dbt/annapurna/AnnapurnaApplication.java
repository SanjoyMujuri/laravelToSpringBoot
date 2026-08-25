package com.gov.dbt.annapurna;

import org.springframework.boot.SpringApplication;
import org.springframework.boot.autoconfigure.SpringBootApplication;
import org.springframework.data.jpa.repository.config.EnableJpaAuditing;

@SpringBootApplication
@EnableJpaAuditing
public class AnnapurnaApplication {

    public static void main(String[] args) {
        SpringApplication.run(AnnapurnaApplication.class, args);
    }
}
