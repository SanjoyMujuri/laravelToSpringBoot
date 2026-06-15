<?php

namespace App\Livewire\Traits;

use Carbon\Carbon;

trait ValidatesAnnapurnaYojanaForm
{
    protected function getValidationRules(?string $section = null): array
    {
        $rules = [];
        $jsonRules = $this->getValidationRulesFromJson();

        $epicRegex = ! empty($jsonRules['epic']['regex'])
            ? 'regex:/' . $jsonRules['epic']['regex'] . '/'
            : 'regex:@^([A-Z]{3}[0-9]{7}|[A-Z0-9/]{8,25})$@';

        $panRegex = ! empty($jsonRules['pan']['regex'])
            ? 'regex:/' . $jsonRules['pan']['regex'] . '/'
            : 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/';

        if ($section !== null) {
            // Section-specific validation (for validateSection)
            if ($section === 'family_identity') {
                if ($this->activeMemberIndex === 0) {
                    $rules['formData.hof_name'] = [
                        'required',
                        'string',
                        'min:2',
                        'max:100',
                        'regex:/^[A-Za-z\s.\-]+$/',
                        // function ($attribute, $value, $fail) {
                        //     if (! $this->checkAadhaarNameMatch($value, $this->formData['hof_aadhaar'] ?? '')) {
                        //         $fail('HOF name must match the name associated with this Aadhaar in the system.');
                        //     }
                        // },
                    ];
                    $rules['formData.hof_dob'] = [
                        'required',
                        'date',
                        'before_or_equal:today',
                        function ($attribute, $value, $fail) {
                            if ($this->getAgeFromDob($value) < 18) {
                                $fail('Head of Family must be at least 18 years old.');
                            }
                        },
                    ];
                    $rules['formData.hof_gender'] = 'required|in:M,F,Others';
                    $rules['formData.hof_physical_disability'] = 'required|in:Yes,No';
                    // if (($this->formData['hof_physical_disability'] ?? '') === 'Yes') {
                    //     $rules['formData.hof_physical_disability_percentage'] = 'nullable|numeric|min:1|max:100';
                    // }

                    if ($this->isHofFemale25to60()) {
                        $rules['formData.hof_applying_for_ay'] = 'required|in:Yes,No';
                    }
                    $rules['formData.contact_no'] = ['required', 'regex:/^[6-9]\d{9}$/'];
                    // $rules['formData.hof_ration_card_id'] = [
                    //     'nullable',
                    //     'regex:/^\d{8,10}$/',
                    //     function ($attribute, $value, $fail) {
                    //         if (! empty($value)) {
                    //             if ($this->checkRationCardLocalCount($value) > 1) {
                    //                 $fail('Duplicate Ration Card number detected within this family.');
                    //             }
                    //             // if (! $this->checkRationCardHouseholdIdUniqueGlobally($value)) {
                    //             //     $fail('This Ration Card Household ID is already registered in another family.');
                    //             // }
                    //         }
                    //     },
                    // ];

                    $rules['formData.religion'] = 'required|in:Buddhism,Christianity,Hinduism,Islam,Jainism,Sikhism,Zoroastrianism,Others';

                    // Category check with document dependency validation
                    $category = $this->formData['category'] ?? '';
                    $rules['formData.category'] = [
                        'required',
                        'in:UR,UR-EWS,SC,ST,OBC,PVTG',
                        function ($attribute, $value, $fail) {
                            /* Commented out document checks
                            if (in_array($category, ['SC', 'ST', 'OBC'])) {
                                if (empty($this->uploadedDocuments['106_hof'])) {
                                    $fail('Caste Certificate document upload is required for SC/ST/OBC category.');
                                }
                            } elseif ($category === 'UR-EWS') {
                                if (empty($this->uploadedDocuments['106_hof'])) {
                                    $fail('EWS Certificate document upload is required for UR-EWS category.');
                                }
                            } elseif ($category === 'PVTG') {
                                if (empty($this->uploadedDocuments['114_hof'])) {
                                    $fail('PVTG Declaration document upload is required for PVTG category.');
                                }
                            }
                            */
                        },
                    ];

                    $rules['formData.district_id'] = 'required';
                    $rules['formData.rural_urban'] = 'required';
                    $rules['formData.blockurban'] = 'required';
                    $rules['formData.gpward'] = 'required';
                    $rules['formData.village_town'] = [
                        'required',
                        'string',
                        'max:200',
                        function ($attribute, $value, $fail) {
                            $address = trim((($this->formData['house_no'] ?? '') ? $this->formData['house_no'] . ', ' : '') . ($this->formData['village_town'] ?? '') . ', P.O. ' . ($this->formData['post_office'] ?? '') . ', P.S. ' . ($this->formData['police_station'] ?? '') . ', PIN ' . ($this->formData['pincode'] ?? ''));
                            if (strlen($address) > 300) {
                                $fail('The total address length must not exceed 300 characters.');
                            }
                        },
                    ];
                    $rules['formData.police_station'] = 'required|string|max:200';
                    $rules['formData.post_office'] = 'required|string|max:200';
                    $rules['formData.pincode'] = 'required|digits:6';

                    $rules['formData.hof_aadhaar'] = [
                        'required',
                        'regex:/^[1-9]\d{11}$/', // no leading zero
                        function ($attribute, $value, $fail) {
                            if (! $this->validateVerhoeff($value)) {
                                $fail('The HOF Aadhaar number is invalid (checksum validation failed).');
                            }
                            if ($this->checkAadhaarLocalCount($value) > 1) {
                                $fail('Duplicate Aadhaar number detected within this family.');
                            }
                            if (! $this->checkAadhaarUniqueGlobally($value)) {
                                $fail($this->aadhaarDuplicateMessage ?: 'This Aadhaar number is already registered in the system.');
                            }
                        },
                    ];

                    // $rules['formData.hof_bank_name'] = ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9\s.\-]+$/'];
                    // $rules['formData.hof_acc_no'] = [
                    //     'required',
                    //     'digits_between:9,18',
                    //     function ($attribute, $value, $fail) {
                    //         if ($this->checkBankAccLocalCount($value) > 1) {
                    //             $fail('Duplicate Bank Account number detected within this family.');
                    //         }
                    //         if (! $this->checkBankAccUniqueGlobally($value)) {
                    //             $fail('This Bank Account number is already registered in the system.');
                    //         }
                    //     },
                    // ];
                    // $rules['formData.hof_ifsc'] = ['required', 'size:11', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'];

                    $isHof18Plus = $this->getAgeFromDob($this->formData['hof_dob'] ?? '') >= 18;
                    $isHofEpicMandatory = $this->getAgeFromDob($this->formData['hof_dob'] ?? '') >= 18;
                    if ($isHofEpicMandatory || ! empty($this->formData['hof_epic_no'])) {
                        $rules['formData.hof_epic_no'] = ['required', $epicRegex];
                        $rules['formData.hof_assembly_constituency'] = 'required';
                        $rules['formData.hof_part_no'] = 'required|regex:/^\d+$/|max:10';
                    } else {
                        $rules['formData.hof_epic_no'] = ['nullable', $epicRegex];
                    }

                    if (in_array($category, ['SC', 'ST', 'OBC'])) {
                        $rules['formData.caste_certificate_no'] = 'nullable|string|max:100'; // Made optional as requested
                    } elseif ($category == 'UR-EWS') {
                        $rules['formData.ews_certificate_no'] = 'nullable|string|max:100'; // Made optional as requested
                    } elseif ($category == 'PVTG') {
                        $rules['formData.pvtg_certificate_no'] = 'nullable|string|max:100'; // Made optional as requested
                    }

                    // HOF Document Upload Checks
                    if (empty($this->uploadedDocuments['1050_hof'])) {
                        $rules['uploadedDocuments.1050_hof'] = 'required';
                    }
                    // if ((($this->formData['hof_applying_for_ay'] ?? '') === 'Yes') && empty($this->uploadedDocuments['104_hof'])) {
                    //     $rules['uploadedDocuments.104_hof'] = 'required';
                    // }
                    if (! empty($this->formData['hof_epic_no']) && empty($this->uploadedDocuments['102_hof'])) {
                        $rules['uploadedDocuments.102_hof'] = 'required';
                    }
                    if (($this->formData['hof_physical_disability'] ?? '') === 'Yes' && empty($this->uploadedDocuments['123_hof'])) {
                        $rules['uploadedDocuments.123_hof'] = 'required';
                    }
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $member = $this->members[$index] ?? [];
                    $rules["members.{$index}.member_type"] = 'required|in:adult,child';
                    $rules["members.{$index}.name"] = [
                        'required',
                        'string',
                        'min:2',
                        'max:100',
                        'regex:/^[A-Za-z\s.\-]+$/',
                        // function ($attribute, $value, $fail) use ($member) {
                        //     if (! $this->checkAadhaarNameMatch($value, $member['aadhaar'] ?? '')) {
                        //         $fail('Member name must match the name associated with this Aadhaar in the system.');
                        //     }
                        // },
                    ];

                    $rules["members.{$index}.physical_disability"] = 'required|in:Yes,No';
                    if (($member['physical_disability'] ?? '') === 'Yes') {
                        // $rules["members.{$index}.physical_disability_percentage"] = 'nullable|numeric|min:1|max:100';
                        if (empty($this->uploadedDocuments["123_member_{$index}"])) {
                            $rules["uploadedDocuments.123_member_{$index}"] = 'required';
                        }
                    }

                    $rules["members.{$index}.dob"] = [
                        'required',
                        'date',
                        'before_or_equal:today',
                        function ($attribute, $value, $fail) use ($member) {
                            $memberAge = $this->getAgeFromDob($value);
                            $memberType = $member['member_type'] ?? 'adult';
                            $eighteenYearsAgo = date('Y-m-d', strtotime('-18 years'));
                            if ($memberType === 'adult' && $value > $eighteenYearsAgo) {
                                $fail('An adult member must be at least 18 years old.');
                            } elseif ($memberType === 'child' && $value < $eighteenYearsAgo) {
                                $fail('A child member must be 18 years or younger.');
                            }

                            $hofDob = $this->formData['hof_dob'] ?? '';
                            if ($hofDob) {
                                $relation = $member['relation'] ?? '';
                                $hofAge = $this->getAgeFromDob($hofDob);
                                if (in_array($relation, ['Mother', 'Father', 'Father-in-law', 'Mother-in-law'])) {
                                    if ($memberAge <= $hofAge) {
                                        $fail("The member's age as '{$relation}' must be greater than the Head of Family's age.");
                                    }
                                } elseif (in_array($relation, ['Son', 'Daughter', 'Son-in-law', 'Daughter-in-law'])) {
                                    if ($memberAge >= $hofAge) {
                                        $fail("The member's age as '{$relation}' must be less than the Head of Family's age.");
                                    }
                                } elseif (in_array($relation, ['Grandson', 'Granddaughter'])) {
                                    if ($memberAge >= $hofAge - 15) {
                                        $fail("The member's age as '{$relation}' must be logically younger than the Head of Family.");
                                    }
                                } elseif (in_array($relation, ['Grandmother', 'Grandfather'])) {
                                    if ($memberAge <= $hofAge + 15) {
                                        $fail("The member's age as '{$relation}' must be logically older than the Head of Family.");
                                    }
                                }
                            }
                        },
                    ];
                    $rules["members.{$index}.gender"] = 'required';
                    $rules["members.{$index}.religion"] = 'required|in:Buddhism,Christianity,Hinduism,Islam,Jainism,Sikhism,Zoroastrianism,Others';
                    $rules["members.{$index}.relation"] = [
                        'required',
                        'string',
                        function ($attribute, $value, $fail) {
                            $allowed = ['Spouse', 'Son', 'Daughter', 'Father', 'Mother', 'Brother', 'Sister', 'Father-in-law', 'Mother-in-law', 'Son-in-law', 'Daughter-in-law', 'Grandson', 'Granddaughter', 'Grandfather', 'Grandmother', 'Uncle', 'Aunt', 'Nephew', 'Niece', 'Others'];
                            if (! str_starts_with($value, 'Others') && ! in_array($value, $allowed)) {
                                $fail('The selected relation with HOF is invalid.');
                            }
                        },
                    ];

                    // $rules["members.{$index}.physical_disability"] = 'required|in:Yes,No';
                    // if (($member['physical_disability'] ?? '') === 'Yes') {
                    //     $rules["members.{$index}.physical_disability_percentage"] = 'required|numeric|min:1|max:100';
                    // }

                    if (($member['member_type'] ?? 'adult') === 'adult') {
                        $rules["members.{$index}.aadhaar"] = [
                            'required',
                            'regex:/^[1-9]\d{11}$/', // no leading zero
                            function ($attribute, $value, $fail) {
                                if (! $this->validateVerhoeff($value)) {
                                    $fail('The Member Aadhaar number is invalid (checksum failed).');
                                }
                                if ($this->checkAadhaarLocalCount($value) > 1) {
                                    $fail('Duplicate Aadhaar number detected within this family.');
                                }
                                if (! $this->checkAadhaarUniqueGlobally($value)) {
                                    $fail($this->aadhaarDuplicateMessage ?: 'This Aadhaar number is already registered in the system.');
                                }
                            },
                        ];

                        $isMember18Plus = $this->getAgeFromDob($member['dob'] ?? '') >= 18;
                        $isMemberEpicMandatory = $this->getAgeFromDob($member['dob'] ?? '') >= 20;
                        if ($isMemberEpicMandatory || ! empty($member['epic_no'])) {
                            $rules["members.{$index}.epic_no"] = ['required', $epicRegex];
                            $rules["members.{$index}.assembly_constituency"] = 'required';
                            $rules["members.{$index}.part_no"] = 'required|regex:/^\d+$/|max:10';
                        } else {
                            $rules["members.{$index}.epic_no"] = ['nullable', $epicRegex];
                        }

                        if ($this->isMemberFemale25to60($index)) {
                            $rules["members.{$index}.applying_for_ay"] = 'required|in:Yes,No';
                        }

                        $rules["members.{$index}.contact_no"] = ['required', 'regex:/^[6-9]\d{9}$/'];

                        // Bank details required for ALL adult members (18+)
                        if ($isMember18Plus) {
                            /* $rules["members.{$index}.bank_name"] = ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9\s.\-]+$/'];
                            $rules["members.{$index}.acc_no"] = [
                                'required',
                                'digits_between:9,18',
                                function ($attribute, $value, $fail) {
                                    if ($this->checkBankAccLocalCount($value) > 1) {
                                        $fail('Duplicate Bank Account number detected within this family.');
                                    }
                                    if (! $this->checkBankAccUniqueGlobally($value)) {
                                        $fail('This Bank Account number is already registered in the system.');
                                    }
                                },
                            ];
                            $rules["members.{$index}.ifsc"] = ['required', 'size:11', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/']; */
                        }

                        // Member Document Upload Checks
                        if (! empty($member['aadhaar']) && empty($this->uploadedDocuments["1050_member_{$index}"])) {
                            $rules["uploadedDocuments.1050_member_{$index}"] = 'required';
                        }
                        // if ($isMember18Plus && empty($this->uploadedDocuments["104_member_{$index}"])) {
                        //     $rules["uploadedDocuments.104_member_{$index}"] = 'required';
                        // }
                        if (($isMemberEpicMandatory || ! empty($member['epic_no'])) && empty($this->uploadedDocuments["102_member_{$index}"])) {
                            $rules["uploadedDocuments.102_member_{$index}"] = 'required';
                        }
                    } else {
                        // Child under 5: Aadhaar optional, otherwise required
                        $age = $this->getAgeFromDob($member['dob'] ?? '');
                        $rules["members.{$index}.aadhaar"] = [];
                        if ($age > 5) {
                            $rules["members.{$index}.aadhaar"][] = 'required';
                        }
                        $rules["members.{$index}.aadhaar"][] = function ($attribute, $value, $fail) {
                            if (empty($value)) {
                                return;
                            }
                            if (! preg_match('/^[1-9]\d{11}$/', $value)) {
                                $fail('Aadhaar must be exactly 12 digits and cannot start with zero.');

                                return;
                            }
                            if (! $this->validateVerhoeff($value)) {
                                $fail('The Member Aadhaar number is invalid (checksum validation failed).');
                            }
                            if ($this->checkAadhaarLocalCount($value) > 1) {
                                $fail('Duplicate Aadhaar number detected within this family.');
                            }
                            if (! $this->checkAadhaarUniqueGlobally($value)) {
                                $fail($this->aadhaarDuplicateMessage ?: 'This Aadhaar number is already registered in the system.');
                            }
                        };
                        $ageForDoc = $this->getAgeFromDob($member['dob'] ?? '');
                        if (($ageForDoc > 5 || ! empty($member['aadhaar'])) && empty($this->uploadedDocuments["1050_member_{$index}"])) {
                            $rules["uploadedDocuments.1050_member_{$index}"] = 'required';
                        }
                    }
                }
            } elseif ($section === 'ration_subsidy') {
                if ($this->activeMemberIndex === 0) {
                    $rules['formData.has_digital_ration_card'] = 'required|in:Yes,No';
                    // $rules['formData.is_lifting_ration'] = 'required|in:Yes,No';
                    if (($this->formData['has_digital_ration_card'] ?? '') === 'Yes') {
                        $rules['formData.ration_card_type'] = 'required';
                        // $rules['formData.hof_ration_card_id'] = [
                        //     'required',
                        //     'regex:/^\d{8,10}$/',
                        //     function ($attribute, $value, $fail) {
                        //         if ($this->checkRationCardLocalCount($value) > 1) {
                        //             $fail('Duplicate Ration Card number detected within this family.');
                        //         }
                        //         // if (! $this->checkRationCardHouseholdIdUniqueGlobally($value)) {
                        //         //     $fail('This Ration Card Household ID is already registered in another family.');
                        //         // }
                        //     },
                        // ];
                        // if (empty($this->uploadedDocuments['105_hof'])) {
                        //     $rules['uploadedDocuments.105_hof'] = 'required';
                        // }
                    }
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $member = $this->members[$index] ?? [];
                    if (($member['member_type'] ?? 'adult') === 'adult') {
                        $rules["members.{$index}.has_digital_ration_card"] = 'required|in:Yes,No';
                        if (($member['has_digital_ration_card'] ?? '') === 'Yes') {
                            $rules["members.{$index}.ration_card_no"] = [
                                'nullable',
                                'string',
                                'max:100',
                                function ($attribute, $value, $fail) {
                                    if ($this->checkRationCardLocalCount($value) > 1) {
                                        $fail('Duplicate Ration Card number detected within this family.');
                                    }
                                    // if (! $this->checkRationCardNoUniqueGlobally($value)) {
                                    //     $fail('This Ration Card number is already registered in the system.');
                                    // }
                                },
                            ];
                            $rules["members.{$index}.ration_card_type"] = 'required';
                            // if (empty($this->uploadedDocuments["105_member_{$index}"])) {
                            //     $rules["uploadedDocuments.105_member_{$index}"] = 'required';
                            // }
                        }
                    }
                }
            } elseif ($section === 'assets') {
                if ($this->activeMemberIndex === 0) {
                    $rules['formData.has_pucca_rooms'] = 'required|in:Yes,No';
                    $rules['formData.owns_land'] = 'required|in:Yes,No';
                    $rules['formData.owns_4_wheeler'] = 'required|in:Yes,No';
                    $rules['formData.has_health_insurance'] = 'required|in:Yes,No';
                    // $rules['formData.total_annual_income'] = 'required|numeric|min:0|max:100000000';

                    if (($this->formData['owns_land'] ?? '') === 'Yes') {
                        $rules['formData.land_size_decimals'] = ['required', 'numeric', 'min:0.01', 'regex:/^\d+(\.\d{1,5})?$/'];
                        // if (empty($this->uploadedDocuments['108_hof'])) {
                        //     $rules['uploadedDocuments.108_hof'] = 'required';
                        // }
                    }

                    if (($this->formData['owns_4_wheeler'] ?? '') === 'Yes') {
                        $rules['formData.num_vehicles'] = 'required|integer|min:1|max:10';
                        foreach ($this->formData['vehicles'] ?? [] as $vi => $vehicle) {
                            // $rules["formData.vehicles.{$vi}.reg_no"] = ['required', 'string', 'regex:/^[A-Z]{2}[ -]?[0-9]{2}[ -]?[A-Z]{1,3}[ -]?[0-9]{4}$/i'];
                            $rules["formData.vehicles.{$vi}.reg_no"] = ['required', 'string', 'alpha_num', 'min:6', 'max:11'];
                            // $rules["formData.vehicles.{$vi}.model"] = 'required|string|max:50';
                        }
                    }

                    if (($this->formData['has_health_insurance'] ?? '') === 'Yes') {
                        $rules['formData.health_insurance_type'] = 'required|in:Government,Private';
                        // if (($this->formData['health_insurance_type'] ?? '') === 'Government') {
                        //     $rules['formData.swasthya_sathi_urn'] = 'required|string|max:17';
                        // }
                        // $rules['formData.health_insurance_premium'] = ['required', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,2})?$/'];
                        // $rules['formData.health_insurance_sum_assured'] = [
                        //     'required',
                        //     'numeric',
                        //     'gt:formData.health_insurance_premium',
                        //     'regex:/^\d+(\.\d{1,2})?$/',
                        // ];
                        // if (empty($this->uploadedDocuments['107_hof'])) {
                        //     $rules['uploadedDocuments.107_hof'] = 'required';
                        // }
                    }
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $member = $this->members[$index] ?? [];
                    if (($member['member_type'] ?? 'adult') === 'adult') {
                        $rules["members.{$index}.has_health_insurance"] = 'required|in:Yes,No';
                        if (($member['has_health_insurance'] ?? '') === 'Yes') {
                            $rules["members.{$index}.health_insurance_type"] = 'required|in:Government,Private';
                            // if (($member['health_insurance_type'] ?? '') === 'Government') {
                            //     $rules["members.{$index}.swasthya_sathi_urn"] = 'required|string|max:17';
                            // }
                            // $rules["members.{$index}.health_insurance_premium"] = ['required', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,2})?$/'];
                            // $rules["members.{$index}.health_insurance_sum_assured"] = [
                            //     'required',
                            //     'numeric',
                            //     'gt:members.'.$index.'.health_insurance_premium',
                            //     'regex:/^\d+(\.\d{1,2})?$/',
                            // ];
                            // if (empty($this->uploadedDocuments["107_member_{$index}"])) {
                            //     $rules["uploadedDocuments.107_member_{$index}"] = 'required';
                            // }
                        }
                    }
                }
            } elseif ($section === 'income_profession') {
                if ($this->activeMemberIndex === 0) {
                    $rules['formData.pays_tax'] = 'required|in:Yes,No';
                    $rules['formData.has_pan_card'] = 'required|in:Yes,No';
                    if (($this->formData['has_pan_card'] ?? '') === 'Yes') {
                        // $rules['formData.hof_pan_name'] = ['required', 'string', 'max:255', 'regex:/^[A-Za-z\s.\-]+$/'];
                        $rules['formData.hof_pan_no'] = [
                            'required',
                            'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/',
                            function ($attribute, $value, $fail) {
                                if ($this->checkPanLocalCount($value) > 1) {
                                    $fail('Duplicate PAN number detected within this family.');
                                }
                                // if (! $this->checkPanUniqueGlobally($value)) {
                                //     $fail('This PAN number is already registered in the system.');
                                // }
                            },
                        ];
                        // if (empty($this->uploadedDocuments['103_hof'])) {
                        //     $rules['uploadedDocuments.103_hof'] = 'required';
                        // }
                    }
                    $rules['formData.has_constitutional_post'] = 'required|in:Yes,No';
                    // if (($this->formData['has_constitutional_post'] ?? '') === 'Yes') {
                    //     $rules['formData.constitutional_post_details'] = 'nullable|regex:/^[0-9]+$/|max:255';
                    // }
                    $rules['formData.has_gst_reg'] = 'required|in:Yes,No';
                    if (($this->formData['has_gst_reg'] ?? '') === 'Yes') {
                        $rules['formData.gstin'] = ['required', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/'];
                    }
                    $rules['formData.has_pensioner'] = 'required|in:Yes,No';
                    // if (($this->formData['has_pensioner'] ?? '') === 'Yes') {
                    //     $rules['formData.pensioner_details'] = 'required|string|max:255';
                    //     if (empty($this->uploadedDocuments['113_hof'])) {
                    //         $rules['uploadedDocuments.113_hof'] = 'required';
                    //     }
                    // }
                    $rules['formData.hof_literate_status'] = 'required|in:Illiterate,' . implode(',', array_keys($this->qualifications));
                    // $rules['formData.hof_highest_qualification'] = 'required|string|max:255';

                    $rules['formData.hof_employment_nature'] = [
                        'nullable',
                        'array',
                        function ($attribute, $value, $fail) {
                            $allowed = $this->getAllowedEmploymentNatures();
                            foreach ($value as $val) {
                                if (! in_array($val, $allowed)) {
                                    $fail('The selected employment nature is invalid.');
                                }
                            }
                        },
                    ];

                    // $rules['formData.num_literate_adults'] = [
                    //     'required',
                    //     'integer',
                    //     'min:0',
                    //     function ($attribute, $value, $fail) {
                    //         // Count adults who have already set their literacy status
                    //         // (newly-added members with empty status are excluded from the sum check
                    //         // — they will be validated when the user fills in their own section)
                    //         $adultsWithStatus = 0;
                    //         // HOF always counts (status set on this very form)
                    //         if (! empty($this->formData['hof_literate_status'])) {
                    //             $adultsWithStatus++;
                    //         }
                    //         foreach ($this->members as $m) {
                    //             if (($m['member_type'] ?? 'adult') === 'adult' && ! empty($m['literate_status'])) {
                    //                 $adultsWithStatus++;
                    //             }
                    //         }
                    //         $lit = (int) ($this->formData['num_literate_adults'] ?? 0);
                    //         $illit = (int) ($this->formData['num_illiterate_adults'] ?? 0);
                    //         if ($adultsWithStatus > 0 && $lit + $illit !== $adultsWithStatus) {
                    //             $fail("The sum of literate adults ({$lit}) and illiterate adults ({$illit}) must equal the number of adults who have provided their literacy status ({$adultsWithStatus}).");
                    //         }
                    //     },
                    // ];
                    // $rules['formData.num_illiterate_adults'] = 'required|integer|min:0';
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $member = $this->members[$index] ?? [];
                    if (($member['member_type'] ?? 'adult') === 'adult') {
                        $rules["members.{$index}.has_pan_card"] = 'required|in:Yes,No';
                        if (($member['has_pan_card'] ?? '') === 'Yes') {
                            // $rules["members.{$index}.pan_name"] = ['required', 'string', 'max:255', 'regex:/^[A-Za-z\s.\-]+$/'];
                            $rules["members.{$index}.pan_no"] = [
                                'required',
                                'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/',
                                function ($attribute, $value, $fail) {
                                    if ($this->checkPanLocalCount($value) > 1) {
                                        $fail('Duplicate PAN number detected within this family.');
                                    }
                                    // if (! $this->checkPanUniqueGlobally($value)) {
                                    //     $fail('This PAN number is already registered in the system.');
                                    // }
                                },
                            ];
                            // if (empty($this->uploadedDocuments["103_member_{$index}"])) {
                            //     $rules["uploadedDocuments.103_member_{$index}"] = 'required';
                            // }
                        }
                        $rules["members.{$index}.literate_status"] = 'required|in:Illiterate,' . implode(',', array_keys($this->qualifications));
                        // if (($member['literate_status'] ?? '') === 'Literate') {
                        //     $rules["members.{$index}.highest_qualification"] = 'required|string|max:255';
                        // }
                        $rules["members.{$index}.employment_nature"] = [
                            'nullable',
                            'array',
                            function ($attribute, $value, $fail) {
                                $allowed = $this->getAllowedEmploymentNatures();
                                foreach ($value as $val) {
                                    if (! in_array($val, $allowed)) {
                                        $fail('The selected employment nature is invalid.');
                                    }
                                }
                            },
                        ];
                    }
                }
            } elseif ($section === 'other_docs') {
                if ($this->activeMemberIndex === 0) {
                    $rules['formData.hof_caa_applied'] = 'required|in:Yes,No';
                    $rules['formData.hof_sir_tribunal_pending'] = 'required|in:Yes,No,Not Applicable';
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $member = $this->members[$index] ?? [];
                    if (($member['member_type'] ?? 'adult') === 'adult') {
                        $rules["members.{$index}.caa_applied"] = 'required|in:Yes,No';
                        $rules["members.{$index}.sir_tribunal_pending"] = 'required|in:Yes,No,Not Applicable';
                    }
                }
            } elseif ($section === 'social_dependents') {
                if ($this->activeMemberIndex > 0) {
                    $index = $this->activeMemberIndex - 1;
                    $member = $this->members[$index] ?? [];
                    if (($member['member_type'] ?? 'adult') === 'child') {
                        $isSchoolRequired = false;
                        if (! empty($member['dob'])) {
                            try {
                                if (Carbon::parse($member['dob'])->age > 6) {
                                    $isSchoolRequired = true;
                                }
                            } catch (\Exception $e) {
                            }
                        }
                        $schoolReqRule = $isSchoolRequired ? 'required' : 'nullable';

                        $rules["members.{$index}.school_grade"] = [$schoolReqRule, 'in:' . implode(',', array_keys($this->schoolGrades))];
                        $rules["members.{$index}.school_name"] = $schoolReqRule . '|string|max:255';
                        $rules["members.{$index}.school_type"] = $schoolReqRule . '|string|max:100';
                        if (($member['school_type'] ?? '') === 'Others') {
                            $rules["members.{$index}.school_type_other"] = 'required|string|max:255';
                        }
                        $rules["members.{$index}.vaccination_status"] = 'required|in:Yes,No';
                        // if (in_array(($member['vaccination_status'] ?? ''), ['Yes', 'Partial'])) {
                        //     $rules["members.{$index}.vaccination_card_id"] = 'required|string|max:100';
                        //     if (empty($this->uploadedDocuments["109_member_{$index}"])) {
                        //         $rules["uploadedDocuments.109_member_{$index}"] = 'required';
                        //     }
                        // }
                        // if (in_array(($member['vaccination_status'] ?? ''), ['No', 'Partial'])) {
                        //     $rules["members.{$index}.vaccination_skip_reason_or_date"] = 'required|string|max:255';
                        // }
                    }
                }
            } elseif ($section === 'gov_benefits') {
                if ($this->activeMemberIndex === 0) {
                    $rules['formData.hof_has_dbt_benefits'] = 'required|in:Yes,No';
                    if (($this->formData['hof_has_dbt_benefits'] ?? 'No') === 'Yes') {
                        foreach ($this->formData['hof_dbt_benefits'] ?? [] as $i => $benefit) {
                            $rules["formData.hof_dbt_benefits.{$i}.scheme_name"] = 'required|string|max:100';
                        }
                    }
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $member = $this->members[$index] ?? [];
                    if (($member['member_type'] ?? 'adult') === 'adult') {
                        $rules["members.{$index}.has_dbt_benefits"] = 'required|in:Yes,No';
                        if (($member['has_dbt_benefits'] ?? 'No') === 'Yes') {
                            foreach ($member['dbt_benefits'] ?? [] as $i => $benefit) {
                                $rules["members.{$index}.dbt_benefits.{$i}.scheme_name"] = 'required|string|max:100';
                            }
                        }
                    }
                }
            }
        } else {
            // Full Form validation on Submit (showConfirmation)
            // Validate all sections for HOF (index 0)
            $rules = [
                'formData.hof_name' => [
                    'required',
                    'string',
                    'min:2',
                    'max:100',
                    'regex:/^[A-Za-z\s.\-]+$/',
                    // function ($attribute, $value, $fail) {
                    //     if (! $this->checkAadhaarNameMatch($value, $this->formData['hof_aadhaar'] ?? '')) {
                    //         $fail('HOF name must match the name associated with this Aadhaar in the system.');
                    //     }
                    // },
                ],
                'formData.hof_dob' => [
                    'required',
                    'date',
                    'before_or_equal:today',
                    function ($attribute, $value, $fail) {
                        if ($this->getAgeFromDob($value) < 18) {
                            $fail('Head of Family must be at least 18 years old.');
                        }
                    },
                ],
                'formData.hof_gender' => 'required|in:M,F,Others',
                'formData.contact_no' => ['required', 'regex:/^[6-9]\d{9}$/'],
                'formData.district_id' => 'required',
                'formData.rural_urban' => 'required',
                'formData.blockurban' => 'required',
                'formData.gpward' => 'required',
                'formData.village_town' => [
                    'required',
                    'string',
                    'max:200',
                    function ($attribute, $value, $fail) {
                        $address = trim((($this->formData['house_no'] ?? '') ? $this->formData['house_no'] . ', ' : '') . ($this->formData['village_town'] ?? '') . ', P.O. ' . ($this->formData['post_office'] ?? '') . ', P.S. ' . ($this->formData['police_station'] ?? '') . ', PIN ' . ($this->formData['pincode'] ?? ''));
                        if (strlen($address) > 300) {
                            $fail('The total address length must not exceed 300 characters.');
                        }
                    },
                ],
                'formData.police_station' => 'required|string|max:200',
                'formData.post_office' => 'required|string|max:200',
                'formData.pincode' => 'required|digits:6',
                'formData.hof_aadhaar' => [
                    'required',
                    'regex:/^[1-9]\d{11}$/', // no leading zero
                    function ($attribute, $value, $fail) {
                        if (! $this->validateVerhoeff($value)) {
                            $fail('The HOF Aadhaar number is invalid (checksum validation failed).');
                        }
                        if ($this->checkAadhaarLocalCount($value) > 1) {
                            $fail('Duplicate Aadhaar number detected within this family.');
                        }
                        if (! $this->checkAadhaarUniqueGlobally($value)) {
                            $fail($this->aadhaarDuplicateMessage ?: 'This Aadhaar number is already registered in the system.');
                        }
                    },
                ],
                'formData.has_digital_ration_card' => 'required|in:Yes,No',
                // 'formData.is_lifting_ration' => 'required|in:Yes,No',
                // 'formData.hof_bank_name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9\s.\-]+$/'],
                // 'formData.hof_acc_no' => [
                //     'required',
                //     'digits_between:9,18',
                //     function ($attribute, $value, $fail) {
                //         if ($this->checkBankAccLocalCount($value) > 1) {
                //             $fail('Duplicate Bank Account number detected within this family.');
                //         }
                //         if (! $this->checkBankAccUniqueGlobally($value)) {
                //             $fail('This Bank Account number is already registered in the system.');
                //         }
                //     },
                // ],
                // 'formData.hof_ifsc' => ['required', 'size:11', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
                'formData.has_pan_card' => 'required|in:Yes,No',
                'formData.has_pucca_rooms' => 'required|in:Yes,No',
                'formData.owns_land' => 'required|in:Yes,No',
                'formData.owns_4_wheeler' => 'required|in:Yes,No',
                'formData.has_health_insurance' => 'required|in:Yes,No',
                'formData.pays_tax' => 'required|in:Yes,No',
                // 'formData.total_annual_income' => 'required|numeric|min:0|max:100000000',
                'formData.has_constitutional_post' => 'required|in:Yes,No',
                'formData.has_gst_reg' => 'required|in:Yes,No',
                'formData.has_pensioner' => 'required|in:Yes,No',
                'formData.hof_caa_applied' => 'required|in:Yes,No',
                'formData.hof_sir_tribunal_pending' => 'required|in:Yes,No,Not Applicable',
                'formData.hof_literate_status' => 'required|in:Illiterate,' . implode(',', array_keys($this->qualifications)),
                'formData.hof_has_dbt_benefits' => 'required|in:Yes,No',
            ];

            $isHof18Plus = $this->getAgeFromDob($this->formData['hof_dob'] ?? '') >= 18;
            if ($isHof18Plus) {
                // $rules['formData.hof_bank_name'] = ['required', 'string', 'min:2', 'max:100', 'regex:/^[\p{L}\s.\-]+$/u'];
                // $rules['formData.hof_acc_no'] = 'required|digits_between:9,18';
                // $rules['formData.hof_ifsc'] = ['required', 'size:11', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'];
            } else {
                // $rules['formData.hof_bank_name'] = ['nullable', 'string', 'min:2', 'max:100', 'regex:/^[\p{L}\s.\-]+$/u'];
                // $rules['formData.hof_acc_no'] = 'nullable|digits_between:9,18';
                // $rules['formData.hof_ifsc'] = ['nullable', 'size:11', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'];
            }

            if ($this->isHofFemale25to60()) {
                $rules['formData.hof_applying_for_ay'] = 'required|in:Yes,No';
            }

            // HOF EPIC Check
            $isHof18Plus = $this->getAgeFromDob($this->formData['hof_dob'] ?? '') >= 18;
            if ($isHof18Plus || ! empty($this->formData['hof_epic_no'])) {
                $rules['formData.hof_epic_no'] = ['required', $epicRegex];
                $rules['formData.hof_assembly_constituency'] = 'required';
                $rules['formData.hof_part_no'] = 'required|regex:/^\d+$/|max:10';
            } else {
                $rules['formData.hof_epic_no'] = ['nullable', $epicRegex];
            }

            $rules['formData.religion'] = 'required|in:Buddhism,Christianity,Hinduism,Islam,Jainism,Sikhism,Zoroastrianism,Others';

            // HOF Category and Documents dependency
            $category = $this->formData['category'] ?? '';
            $rules['formData.category'] = [
                'required',
                'in:UR,UR-EWS,SC,ST,OBC,PVTG',
                function ($attribute, $value, $fail) {
                    /* Commented out document checks
                    if (in_array($category, ['SC', 'ST', 'OBC'])) {
                        if (empty($this->uploadedDocuments['106_hof'])) {
                            $fail('Caste Certificate document upload is required for SC/ST/OBC category.');
                        }
                    } elseif ($category === 'UR-EWS') {
                        if (empty($this->uploadedDocuments['106_hof'])) {
                            $fail('EWS Certificate document upload is required for UR-EWS category.');
                        }
                    } elseif ($category === 'PVTG') {
                        if (empty($this->uploadedDocuments['114_hof'])) {
                            $fail('PVTG Declaration document upload is required for PVTG category.');
                        }
                    }
                    */
                },
            ];

            if (in_array($category, ['SC', 'ST', 'OBC'])) {
                $rules['formData.caste_certificate_no'] = 'nullable|string|max:100'; // Made optional as requested
            } elseif ($category == 'UR-EWS') {
                $rules['formData.ews_certificate_no'] = 'nullable|string|max:100'; // Made optional as requested
            } elseif ($category == 'PVTG') {
                $rules['formData.pvtg_certificate_no'] = 'nullable|string|max:100'; // Made optional as requested
            }

            // HOF Ration Card Check
            if (($this->formData['has_digital_ration_card'] ?? '') === 'Yes') {
                $rules['formData.ration_card_type'] = 'required';
                // $rules['formData.hof_ration_card_id'] = [
                //     'required',
                //     'regex:/^\d{8,10}$/',
                //     function ($attribute, $value, $fail) {
                //         if ($this->checkRationCardLocalCount($value) > 1) {
                //             $fail('Duplicate Ration Card number detected within this family.');
                //         }
                //         // if (! $this->checkRationCardHouseholdIdUniqueGlobally($value)) {
                //         //     $fail('This Ration Card Household ID is already registered in another family.');
                //         // }
                //     },
                // ];
                // if (empty($this->uploadedDocuments['105_hof'])) {
                //     $rules['uploadedDocuments.105_hof'] = 'required';
                // }
            }

            // HOF Landholding Check
            if (($this->formData['owns_land'] ?? '') === 'Yes') {
                $rules['formData.land_size_decimals'] = ['required', 'numeric', 'min:0.01', 'regex:/^\d+(\.\d{1,5})?$/'];
                // if (empty($this->uploadedDocuments['108_hof'])) {
                //     $rules['uploadedDocuments.108_hof'] = 'required';
                // }
            }

            // HOF Vehicles Check
            if (($this->formData['owns_4_wheeler'] ?? '') === 'Yes') {
                $rules['formData.num_vehicles'] = 'required|integer|min:1|max:10';
                foreach ($this->formData['vehicles'] ?? [] as $vi => $vehicle) {
                    $rules["formData.vehicles.{$vi}.reg_no"] = ['required', 'string', 'alpha_num', 'min:6', 'max:11'];
                    // $rules["formData.vehicles.{$vi}.model"] = 'required|string|max:50';
                }
            }

            // HOF Health Insurance Check
            // if (($this->formData['has_health_insurance'] ?? '') === 'Yes') {
            //     $rules['formData.health_insurance_type'] = 'required|in:Government,Private';
            //     $rules['formData.health_insurance_premium'] = ['required', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,2})?$/'];
            //     $rules['formData.health_insurance_sum_assured'] = [
            //         'required',
            //         'numeric',
            //         'gt:formData.health_insurance_premium',
            //         'regex:/^\d+(\.\d{1,2})?$/',
            //     ];
            //     if (empty($this->uploadedDocuments['107_hof'])) {
            //         $rules['uploadedDocuments.107_hof'] = 'required';
            //     }
            // }

            // if (($this->formData['health_insurance_type'] ?? '') === 'Government') {
            //     $rules['formData.swasthya_sathi_urn'] = 'required|string|max:17';
            // }

            // HOF PAN Check
            if (($this->formData['has_pan_card'] ?? '') === 'Yes') {
                // $rules['formData.hof_pan_name'] = ['required', 'string', 'max:255', 'regex:/^[A-Za-z\s.\-]+$/'];
                $rules['formData.hof_pan_no'] = [
                    'required',
                    'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/',
                    function ($attribute, $value, $fail) {
                        if ($this->checkPanLocalCount($value) > 1) {
                            $fail('Duplicate PAN number detected within this family.');
                        }
                        // if (! $this->checkPanUniqueGlobally($value)) {
                        //     $fail('This PAN number is already registered in the system.');
                        // }
                    },
                ];
                // if (empty($this->uploadedDocuments['103_hof'])) {
                //     $rules['uploadedDocuments.103_hof'] = 'required';
                // }
            }

            // if (($this->formData['has_constitutional_post'] ?? '') === 'Yes') {
            //     $rules['formData.constitutional_post_details'] = 'nullable|regex:/^[0-9]+$/|max:255';
            // }
            if (($this->formData['has_gst_reg'] ?? '') === 'Yes') {
                $rules['formData.gstin'] = ['required', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/'];
            }
            // if (($this->formData['has_pensioner'] ?? '') === 'Yes') {
            //     $rules['formData.pensioner_details'] = 'required|string|max:255';
            //     if (empty($this->uploadedDocuments['113_hof'])) {
            //         $rules['uploadedDocuments.113_hof'] = 'required';
            //     }
            // }
            // if (($this->formData['hof_literate_status'] ?? '') === 'Literate') {
            //     $rules['formData.hof_highest_qualification'] = 'required|string|max:255';
            // }

            $rules['formData.hof_employment_nature'] = [
                'nullable',
                'array',
                function ($attribute, $value, $fail) {
                    $allowed = $this->getAllowedEmploymentNatures();
                    foreach ($value as $val) {
                        if (! in_array($val, $allowed)) {
                            $fail('The selected employment nature is invalid.');
                        }
                    }
                },
            ];

            // HOF CAA Check
            // if (($this->formData['hof_caa_status'] ?? '') === 'Applied') {
            //     $rules['formData.hof_caa_app_no'] = 'required|string|max:100';
            // } elseif (($this->formData['hof_caa_status'] ?? '') === 'Issued') {
            //     $rules['formData.hof_caa_cert_no'] = 'required|string|max:100';
            //     if (empty($this->uploadedDocuments['1150_hof'])) {
            //         $rules['uploadedDocuments.1150_hof'] = 'required';
            //     }
            // }

            // HOF SIR Check
            // if (($this->formData['hof_sir_status'] ?? '') === 'Yes') {
            //     $rules['formData.hof_sir_case_details'] = 'required|string|max:255';
            //     if (empty($this->uploadedDocuments['110_hof'])) {
            //         $rules['uploadedDocuments.110_hof'] = 'required';
            //     }
            // }

            // HOF KCC Cards Checks
            // foreach ($this->formData['hof_kcc_cards'] ?? [] as $ki => $card) {
            //     // $rules["formData.hof_kcc_cards.{$ki}.type"] = 'required';
            //     if (! empty($card['type']) && $card['type'] !== 'None') {
            //         $rules["formData.hof_kcc_cards.{$ki}.id_no"] = 'required|string|max:100';
            //         $rules["formData.hof_kcc_cards.{$ki}.date"] = 'nullable|date|before:today';
            //         $rules["formData.hof_kcc_cards.{$ki}.issuing_authority"] = 'nullable|string|max:255';
            //         if (empty($this->uploadedDocuments["114_hof_kcc_{$ki}"])) {
            //             $rules["uploadedDocuments.114_hof_kcc_{$ki}"] = 'required';
            //         }
            //     }
            // }

            // HOF DBT Benefits Checks
            if (($this->formData['hof_has_dbt_benefits'] ?? 'No') === 'Yes') {
                foreach ($this->formData['hof_dbt_benefits'] ?? [] as $i => $benefit) {
                    $rules["formData.hof_dbt_benefits.{$i}.scheme_name"] = 'required|string|max:100';
                }
            }

            // Family Member Count Check
            $rules['formData.num_family_members'] = [
                'required',
                'integer',
                'min:1',
                'max:10',
                function ($attribute, $value, $fail) {
                    $actualCount = count($this->members) + 1;
                    if ((int) $value !== $actualCount) {
                        $fail("Family Member Count must match the actual number of members entered ({$actualCount}).");
                    }
                },
            ];

            // Literate/Illiterate Counts cross check
            $rules['formData.num_literate_adults'] = [
                'required',
                'integer',
                'min:0',
                // function ($attribute, $value, $fail) {
                //     // Only count adults who have already provided their literacy status
                //     $adultsWithStatus = 0;
                //     if (! empty($this->formData['hof_literate_status'])) {
                //         $adultsWithStatus++;
                //     }
                //     foreach ($this->members as $m) {
                //         if (($m['member_type'] ?? 'adult') === 'adult' && ! empty($m['literate_status'])) {
                //             $adultsWithStatus++;
                //         }
                //     }
                //     $lit = (int) ($this->formData['num_literate_adults'] ?? 0);
                //     $illit = (int) ($this->formData['num_illiterate_adults'] ?? 0);
                //     if ($adultsWithStatus > 0 && $lit + $illit !== $adultsWithStatus) {
                //         $fail("The sum of literate adults ({$lit}) and illiterate adults ({$illit}) must equal the number of adults who have provided their literacy status ({$adultsWithStatus}).");
                //     }
                // },
            ];
            $rules['formData.num_illiterate_adults'] = 'required|integer|min:0';

            // Check HOF Core Documents
            if (empty($this->uploadedDocuments['1050_hof'])) {
                $rules['uploadedDocuments.1050_hof'] = 'required';
            }
            // if ((($this->formData['hof_applying_for_ay'] ?? '') === 'Yes') && empty($this->uploadedDocuments['104_hof'])) {
            //     $rules['uploadedDocuments.104_hof'] = 'required';
            // }
            if (! empty($this->formData['hof_epic_no']) && empty($this->uploadedDocuments['102_hof'])) {
                $rules['uploadedDocuments.102_hof'] = 'required';
            }
            $rules['formData.hof_physical_disability'] = 'required|in:Yes,No';
            if (($this->formData['hof_physical_disability'] ?? '') === 'Yes') {
                // $rules['formData.hof_physical_disability_percentage'] = 'nullable|numeric|min:1|max:100';
                if (empty($this->uploadedDocuments['123_hof'])) {
                    $rules['uploadedDocuments.123_hof'] = 'required';
                }
            }

            // 2. Validate all members rules
            foreach ($this->members as $index => $member) {
                $rules["members.{$index}.member_type"] = 'required|in:adult,child';
                $rules["members.{$index}.name"] = [
                    'required',
                    'string',
                    'min:2',
                    'max:100',
                    'regex:/^[A-Za-z\s.\-]+$/',
                    // function ($attribute, $value, $fail) use ($member) {
                    //     if (! $this->checkAadhaarNameMatch($value, $member['aadhaar'] ?? '')) {
                    //         $fail('Member name must match the name associated with this Aadhaar in the system.');
                    //     }
                    // },
                ];

                $rules["members.{$index}.physical_disability"] = 'required|in:Yes,No';
                if (($member['physical_disability'] ?? '') === 'Yes') {
                    // $rules["members.{$index}.physical_disability_percentage"] = 'nullable|numeric|min:1|max:100';
                    if (empty($this->uploadedDocuments["123_member_{$index}"])) {
                        $rules["uploadedDocuments.123_member_{$index}"] = 'required';
                    }
                }
                $rules["members.{$index}.dob"] = [
                    'required',
                    'date',
                    'before_or_equal:today',
                    function ($attribute, $value, $fail) use ($member) {
                        $memberAge = $this->getAgeFromDob($value);
                        $memberType = $member['member_type'] ?? 'adult';
                        $eighteenYearsAgo = date('Y-m-d', strtotime('-18 years'));
                        if ($memberType === 'adult' && $value > $eighteenYearsAgo) {
                            $fail('An adult member must be at least 18 years old.');
                        } elseif ($memberType === 'child' && $value < $eighteenYearsAgo) {
                            $fail('A child member must be 18 years or younger.');
                        }

                        $hofDob = $this->formData['hof_dob'] ?? '';
                        if ($hofDob) {
                            $relation = $member['relation'] ?? '';
                            $hofAge = $this->getAgeFromDob($hofDob);
                            if (in_array($relation, ['Mother', 'Father', 'Father-in-law', 'Mother-in-law'])) {
                                if ($memberAge <= $hofAge) {
                                    $fail("The member's age as '{$relation}' must be greater than HOF's age.");
                                }
                            } elseif (in_array($relation, ['Son', 'Daughter', 'Son-in-law', 'Daughter-in-law'])) {
                                if ($memberAge >= $hofAge) {
                                    $fail("The member's age as '{$relation}' must be less than HOF's age.");
                                }
                            } elseif (in_array($relation, ['Grandson', 'Granddaughter'])) {
                                if ($memberAge >= $hofAge - 15) {
                                    $fail("The member's age as '{$relation}' must be logically younger than the Head of Family.");
                                }
                            } elseif (in_array($relation, ['Grandmother', 'Grandfather'])) {
                                if ($memberAge <= $hofAge + 15) {
                                    $fail("The member's age as '{$relation}' must be logically older than the Head of Family.");
                                }
                            }
                        }
                    },
                ];
                $rules["members.{$index}.gender"] = 'required';
                $rules["members.{$index}.religion"] = 'required|in:Buddhism,Christianity,Hinduism,Islam,Jainism,Sikhism,Zoroastrianism,Others';
                $rules["members.{$index}.relation"] = [
                    'required',
                    'string',
                    function ($attribute, $value, $fail) {
                        $allowed = ['Spouse', 'Son', 'Daughter', 'Father', 'Mother', 'Brother', 'Sister', 'Father-in-law', 'Mother-in-law', 'Son-in-law', 'Daughter-in-law', 'Grandson', 'Granddaughter', 'Grandfather', 'Grandmother', 'Uncle', 'Aunt', 'Nephew', 'Niece', 'Others'];
                        if (! str_starts_with($value, 'Others') && ! in_array($value, $allowed)) {
                            $fail('The selected relation with HOF is invalid.');
                        }
                    },
                ];

                if (($member['member_type'] ?? 'adult') === 'adult') {
                    $rules["members.{$index}.aadhaar"] = [
                        'required',
                        'regex:/^[1-9]\d{11}$/',
                        function ($attribute, $value, $fail) {
                            if (! $this->validateVerhoeff($value)) {
                                $fail('The Member Aadhaar number is invalid (checksum failed).');
                            }
                            if ($this->checkAadhaarLocalCount($value) > 1) {
                                $fail('Duplicate Aadhaar number detected within this family.');
                            }
                            if (! $this->checkAadhaarUniqueGlobally($value)) {
                                $fail($this->aadhaarDuplicateMessage ?: 'This Aadhaar number is already registered in the system.');
                            }
                        },
                    ];

                    $isMember18Plus = $this->getAgeFromDob($member['dob'] ?? '') >= 18;
                    $isMemberEpicMandatory = $this->getAgeFromDob($member['dob'] ?? '') >= 20;
                    if ($isMemberEpicMandatory || ! empty($member['epic_no'])) {
                        $rules["members.{$index}.epic_no"] = ['required', $epicRegex];
                        $rules["members.{$index}.assembly_constituency"] = 'required';
                        $rules["members.{$index}.part_no"] = 'required|regex:/^\d+$/|max:10';
                    } else {
                        $rules["members.{$index}.epic_no"] = ['nullable', $epicRegex];
                    }

                    $rules["members.{$index}.contact_no"] = ['required', 'regex:/^[6-9]\d{9}$/'];

                    $rules["members.{$index}.has_digital_ration_card"] = 'required|in:Yes,No';
                    if (($member['has_digital_ration_card'] ?? '') === 'Yes') {
                        $rules["members.{$index}.ration_card_no"] = [
                            'nullable',
                            'string',
                            'max:100',
                            function ($attribute, $value, $fail) {
                                if (! empty($value) && $this->checkRationCardLocalCount($value) > 1) {
                                    $fail('Duplicate Ration Card number detected within this family.');
                                }
                                // if (! $this->checkRationCardNoUniqueGlobally($value)) {
                                //     $fail('This Ration Card number is already registered in the system.');
                                // }
                            },
                        ];
                        $rules["members.{$index}.ration_card_type"] = 'required';
                        // if (empty($this->uploadedDocuments["105_member_{$index}"])) {
                        //     $rules["uploadedDocuments.105_member_{$index}"] = 'required';
                        // }
                    }

                    $rules["members.{$index}.has_pan_card"] = 'required|in:Yes,No';
                    if (($member['has_pan_card'] ?? '') === 'Yes') {
                        // $rules["members.{$index}.pan_name"] = ['required', 'string', 'max:255', 'regex:/^[A-Za-z\s.\-]+$/'];
                        $rules["members.{$index}.pan_no"] = [
                            'required',
                            'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/',
                            function ($attribute, $value, $fail) {
                                if ($this->checkPanLocalCount($value) > 1) {
                                    $fail('Duplicate PAN number detected within this family.');
                                }
                                // if (! $this->checkPanUniqueGlobally($value)) {
                                //     $fail('This PAN number is already registered in the system.');
                                // }
                            },
                        ];
                        // if (empty($this->uploadedDocuments["103_member_{$index}"])) {
                        //     $rules["uploadedDocuments.103_member_{$index}"] = 'required';
                        // }
                    }

                    // $rules["members.{$index}.has_health_insurance"] = 'required|in:Yes,No';
                    // if (($member['has_health_insurance'] ?? '') === 'Yes') {
                    //     $rules["members.{$index}.health_insurance_type"] = 'required|in:Government,Private';
                    //     $rules["members.{$index}.health_insurance_premium"] = ['required', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,2})?$/'];
                    //     $rules["members.{$index}.health_insurance_sum_assured"] = [
                    //         'required',
                    //         'numeric',
                    //         'gt:members.'.$index.'.health_insurance_premium',
                    //         'regex:/^\d+(\.\d{1,2})?$/',
                    //     ];
                    //     if (empty($this->uploadedDocuments["107_member_{$index}"])) {
                    //         $rules["uploadedDocuments.107_member_{$index}"] = 'required';
                    //     }
                    // }

                    // if (($member['health_insurance_type'] ?? '') === 'Government') {
                    //     $rules["members.{$index}.swasthya_sathi_urn"] = 'required|string|max:17';
                    // }

                    // $rules["members.{$index}.caa_status"] = 'required|in:Not Applicable,Applied,Issued';
                    // if (($member['caa_status'] ?? '') === 'Applied') {
                    //     $rules["members.{$index}.caa_app_no"] = 'required|string|max:100';
                    // } elseif (($member['caa_status'] ?? '') === 'Issued') {
                    //     $rules["members.{$index}.caa_cert_no"] = 'required|string|max:100';
                    //     if (empty($this->uploadedDocuments["1150_member_{$index}"])) {
                    //         $rules["uploadedDocuments.1150_member_{$index}"] = 'required';
                    //     }
                    // }

                    // $rules["members.{$index}.sir_status"] = 'required|in:Not Applicable,No,Yes';
                    // if (($member['sir_status'] ?? '') === 'Yes') {
                    //     $rules["members.{$index}.sir_case_details"] = 'required|string|max:255';
                    //     if (empty($this->uploadedDocuments["110_member_{$index}"])) {
                    //         $rules["uploadedDocuments.110_member_{$index}"] = 'required';
                    //     }
                    // }

                    $rules["members.{$index}.literate_status"] = 'required|in:Illiterate,' . implode(',', array_keys($this->qualifications));
                    // if (($member['literate_status'] ?? '') === 'Literate') {
                    //     $rules["members.{$index}.highest_qualification"] = 'required|string|max:255';
                    // }

                    $rules["members.{$index}.has_dbt_benefits"] = 'required|in:Yes,No';
                    if (($member['has_dbt_benefits'] ?? 'No') === 'Yes') {
                        foreach ($member['dbt_benefits'] ?? [] as $i => $benefit) {
                            $rules["members.{$index}.dbt_benefits.{$i}.scheme_name"] = 'required|string|max:100';
                        }
                    }

                    if ($this->isMemberFemale25to60($index)) {
                        $rules["members.{$index}.applying_for_ay"] = 'required|in:Yes,No';
                    }

                    // Bank details required for ALL adult members (18+)
                    if ($isMember18Plus) {
                        /* $rules["members.{$index}.bank_name"] = ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9\s.\-]+$/'];
                        $rules["members.{$index}.acc_no"] = [
                            'required',
                            'digits_between:9,18',
                            function ($attribute, $value, $fail) {
                                if ($this->checkBankAccLocalCount($value) > 1) {
                                    $fail('Duplicate Bank Account number detected within this family.');
                                }
                                if (! $this->checkBankAccUniqueGlobally($value)) {
                                    $fail('This Bank Account number is already registered in the system.');
                                }
                            },
                        ];
                        $rules["members.{$index}.ifsc"] = ['required', 'size:11', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/']; */
                    } else {
                        /* $rules["members.{$index}.bank_name"] = ['nullable', 'string', 'min:2', 'max:100', 'regex:/^[\p{L}\s.\-]+$/u'];
                        $rules["members.{$index}.acc_no"] = 'nullable|digits_between:9,18';
                        $rules["members.{$index}.ifsc"] = ['nullable', 'size:11', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/']; */
                    }

                    // foreach ($member['kcc_cards'] ?? [] as $ki => $card) {
                    //     // $rules["members.{$index}.kcc_cards.{$ki}.type"] = 'required';
                    //     if (! empty($card['type']) && $card['type'] !== 'None') {
                    //         $rules["members.{$index}.kcc_cards.{$ki}.id_no"] = 'required|string|max:100';
                    //         $rules["members.{$index}.kcc_cards.{$ki}.date"] = 'nullable|date|before:today';
                    //         $rules["members.{$index}.kcc_cards.{$ki}.issuing_authority"] = 'nullable|string|max:255';
                    //         if (empty($this->uploadedDocuments["114_member_{$index}_kcc_{$ki}"])) {
                    //             $rules["uploadedDocuments.114_member_{$index}_kcc_{$ki}"] = 'required';
                    //         }
                    //     }
                    // }

                    // Documents for adult members
                    if (! empty($member['aadhaar']) && empty($this->uploadedDocuments["1050_member_{$index}"])) {
                        $rules["uploadedDocuments.1050_member_{$index}"] = 'required';
                    }
                    // if ($isMember18Plus && empty($this->uploadedDocuments["104_member_{$index}"])) {
                    //     $rules["uploadedDocuments.104_member_{$index}"] = 'required';
                    // }
                    if (($isMemberEpicMandatory || ! empty($member['epic_no'])) && empty($this->uploadedDocuments["102_member_{$index}"])) {
                        $rules["uploadedDocuments.102_member_{$index}"] = 'required';
                    }
                } elseif (($member['member_type'] ?? 'adult') === 'child') {
                    $isSchoolRequired = false;
                    if (! empty($member['dob'])) {
                        try {
                            if (Carbon::parse($member['dob'])->age > 6) {
                                $isSchoolRequired = true;
                            }
                        } catch (\Exception $e) {
                        }
                    }
                    $schoolReqRule = $isSchoolRequired ? 'required' : 'nullable';

                    $rules["members.{$index}.school_grade"] = [$schoolReqRule, 'in:' . implode(',', array_keys($this->schoolGrades))];
                    $rules["members.{$index}.school_name"] = $schoolReqRule . '|string|max:255';
                    $rules["members.{$index}.school_type"] = $schoolReqRule . '|string|max:100';
                    if (($member['school_type'] ?? '') === 'Others') {
                        $rules["members.{$index}.school_type_other"] = 'required|string|max:255';
                    }
                    $rules["members.{$index}.vaccination_status"] = 'required|in:Yes,No';
                    // if (in_array(($member['vaccination_status'] ?? ''), ['Yes', 'Partial'])) {
                    //     $rules["members.{$index}.vaccination_card_id"] = 'required|string|max:100';
                    //     if (empty($this->uploadedDocuments["109_member_{$index}"])) {
                    //         $rules["uploadedDocuments.109_member_{$index}"] = 'required';
                    //     }
                    // }
                    // if (in_array(($member['vaccination_status'] ?? ''), ['No', 'Partial'])) {
                    //     $rules["members.{$index}.vaccination_skip_reason_or_date"] = 'required|string|max:255';
                    // }

                    // Child Aadhaar constraint (required if > 5 years)
                    $age = $this->getAgeFromDob($member['dob'] ?? '');
                    $rules["members.{$index}.aadhaar"] = [];
                    if ($age > 5) {
                        $rules["members.{$index}.aadhaar"][] = 'required';
                    }
                    $rules["members.{$index}.aadhaar"][] = function ($attribute, $value, $fail) {
                        if (empty($value)) {
                            return;
                        }
                        if (! preg_match('/^[1-9]\d{11}$/', $value)) {
                            $fail('Aadhaar must be exactly 12 digits and cannot start with zero.');

                            return;
                        }
                        if (! $this->validateVerhoeff($value)) {
                            $fail('The Member Aadhaar number is invalid (checksum validation failed).');
                        }
                        if ($this->checkAadhaarLocalCount($value) > 1) {
                            $fail('Duplicate Aadhaar number detected within this family.');
                        }
                        if (! $this->checkAadhaarUniqueGlobally($value)) {
                            $fail($this->aadhaarDuplicateMessage ?: 'This Aadhaar number is already registered in the system.');
                        }
                    };
                    $ageForDoc = $this->getAgeFromDob($member['dob'] ?? '');
                    if (($ageForDoc > 5 || ! empty($member['aadhaar'])) && empty($this->uploadedDocuments["1050_member_{$index}"])) {
                        $rules["uploadedDocuments.1050_member_{$index}"] = 'required';
                    }
                }
            }

            // Cross-field Annapurna eligibility checkbox check (at least one member applying for AY)
            $rules['formData.agree_consent'] = [
                'accepted',
                function ($attribute, $value, $fail) {
                    $hofApplying = ($this->isHofFemale25to60() || ($this->formData['hof_applying_for_ay'] ?? '') === 'Yes');
                    $memberApplying = false;
                    foreach ($this->members as $m) {
                        if (($m['member_type'] ?? '') === 'adult' && ($m['applying_for_ay'] ?? '') === 'Yes') {
                            $memberApplying = true;
                            break;
                        }
                    }
                    // if (! $hofApplying && ! $memberApplying) {
                    //     $fail('At least one family member must be selected for Annapurna Yojana.');
                    // }
                },
            ];
        }

        return $rules;
    }

    protected function getValidationMessages(?string $section = null): array
    {
        $messages = [];

        if ($section !== null) {
            // Section-specific validation messages
            if ($section === 'family_identity') {
                if ($this->activeMemberIndex === 0) {
                    $messages['formData.hof_name.required'] = 'Head of Family name is required.';
                    $messages['formData.hof_name.min'] = 'HOF name must be at least 2 characters.';
                    $messages['formData.hof_name.max'] = 'HOF name must not exceed 100 characters.';
                    $messages['formData.hof_name.regex'] = 'Name should contain letters, spaces, dots, and hyphens only.';
                    $messages['formData.hof_dob.required'] = 'HOF Date of Birth is required.';
                    $messages['formData.hof_dob.before_or_equal'] = 'Date of Birth must be in the past or today.';
                    $messages['formData.hof_gender.required'] = 'HOF Gender is required.';
                    $messages['formData.hof_physical_disability.required'] = 'Please select whether the Head of Family has a physical disability. (অনুগ্রহ করে জানান পরিবার প্রধানের শারীরিক প্রতিবন্ধকতা আছে কি না)';
                    // $messages['formData.hof_physical_disability_percentage.required'] = 'Please enter the percentage of physical disability for the Head of Family. (অনুগ্রহ করে পরিবার প্রধানের শারীরিক প্রতিবন্ধকতার শতাংশ উল্লেখ করুন)';
                    if ($this->isHofFemale25to60()) {
                        $messages['formData.hof_applying_for_ay.required'] = 'Please select if HOF is applying for Annapurna Yojana.';
                    }
                    $messages['formData.hof_gender.in'] = 'HOF Gender must be Male, Female, or Other.';
                    $messages['formData.hof_physical_disability.required'] = 'HOF Physical Disability selection is required.';
                    $messages['formData.hof_physical_disability.in'] = 'HOF Physical Disability must be Yes or No.';
                    // $messages['formData.hof_physical_disability_percentage.required'] = 'HOF Physical Disability Percentage is required when Disability is Yes.';
                    // $messages['formData.hof_physical_disability_percentage.numeric'] = 'Percentage must be a number.';
                    $messages['formData.contact_no.required'] = 'Contact number is required.';
                    $messages['formData.contact_no.regex'] = 'Contact number must be exactly 10 digits and start with 6, 7, 8, or 9.';
                    // $messages['formData.hof_ration_card_id.regex'] = 'Ration card Household ID must be between 8 and 10 digits.';
                    $messages['formData.category.required'] = 'Category is required.';
                    $messages['formData.religion.required'] = 'Religion is required.';
                    $messages['formData.category.in'] = 'Category must be UR, UR-EWS, SC, ST, OBC, or PVTG.';
                    $messages['formData.caste_certificate_no.required'] = 'Caste Certificate number is required for SC/ST/OBC.';
                    $messages['formData.ews_certificate_no.required'] = 'EWS Certificate number is required for General (EWS).';
                    $messages['formData.pvtg_certificate_no.required'] = 'PVTG Certificate number is required for PVTG.';
                    $messages['formData.district_id.required'] = 'District is required.';
                    $messages['formData.rural_urban.required'] = 'Rural/Urban area selection is required.';
                    $messages['formData.blockurban.required'] = 'Block/Municipality is required.';
                    $messages['formData.gpward.required'] = 'GP/Ward is required.';
                    $messages['formData.village_town.required'] = 'Village/Town/City is required.';
                    $messages['formData.police_station.required'] = 'Police Station is required.';
                    $messages['formData.post_office.required'] = 'Post Office is required.';
                    $messages['formData.pincode.required'] = 'Pincode is required.';
                    $messages['formData.pincode.digits'] = 'Pincode must be exactly 6 digits.';
                    $messages['formData.hof_aadhaar.required'] = 'HOF Aadhaar number is required.';
                    $messages['formData.hof_aadhaar.regex'] = 'Aadhaar must be exactly 12 digits and cannot start with zero.';
                    $messages['formData.hof_bank_name.required'] = 'HOF Bank Name is required.';
                    $messages['formData.hof_bank_name.regex'] = 'Bank Name should contain alphanumeric characters only.';
                    $messages['formData.hof_acc_no.required'] = 'HOF Account Number is required.';
                    $messages['formData.hof_acc_no.digits_between'] = 'Account Number must be 9 to 18 digits.';
                    $messages['formData.hof_ifsc.required'] = 'HOF IFSC Code is required.';
                    $messages['formData.hof_ifsc.size'] = 'IFSC Code must be exactly 11 characters.';
                    $messages['formData.hof_ifsc.regex'] = 'IFSC format is invalid (e.g. SBIN0001234).';
                    $messages['formData.hof_epic_no.required'] = 'HOF Voter ID (EPIC) is required.';
                    $messages['formData.hof_epic_no.regex'] = 'Voter ID (EPIC) format is invalid (e.g. ABC1234567).';
                    $messages['formData.hof_assembly_constituency.required'] = 'HOF Assembly Constituency is required.';
                    $messages['formData.hof_part_no.required'] = 'HOF Part Number is required.';
                    $messages['formData.hof_part_no.regex'] = 'HOF Part Number must be numeric.';

                    $messages['uploadedDocuments.1050_hof.required'] = 'HOF Aadhaar card document upload is required.';
                    // $messages['uploadedDocuments.104_hof.required'] = 'HOF Bank passbook document upload is required since HOF is applying for AY.';
                    $messages['uploadedDocuments.102_hof.required'] = 'HOF Voter card (EPIC) document upload is required.';
                    $messages['uploadedDocuments.123_hof.required'] = 'HOF Disability Certificate document upload is required.';
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $messages["members.{$index}.member_type.required"] = 'Member category (Adult/Child) is required.';
                    $messages["members.{$index}.name.required"] = 'Member name is required.';
                    $messages["members.{$index}.name.min"] = 'Member name must be at least 2 characters.';
                    $messages["members.{$index}.name.max"] = 'Member name must not exceed 100 characters.';
                    $messages["members.{$index}.name.regex"] = 'Member name should contain letters, spaces, dots, and hyphens only.';
                    $messages["members.{$index}.physical_disability.required"] = 'Member Physical Disability Yes/No is required.';
                    $messages["members.{$index}.physical_disability.in"] = 'Member Physical Disability must be Yes or No.';
                    // $messages["members.{$index}.physical_disability_percentage.required"] = 'Disability percentage is required when Yes is selected.';
                    // $messages["members.{$index}.physical_disability_percentage.numeric"] = 'Disability percentage must be a number.';
                    $messages["members.{$index}.dob.required"] = 'Member DOB is required.';
                    $messages["members.{$index}.dob.before_or_equal"] = 'Member Date of Birth must be in the past or today.';
                    $messages["members.{$index}.gender.required"] = 'Member Gender is required.';
                    $messages["members.{$index}.relation.required"] = 'Member Relation is required.';
                    $messages["members.{$index}.religion.required"] = 'Member Religion is required.';
                    $messages["members.{$index}.physical_disability.required"] = 'Please select whether the member has a physical disability. (অনুগ্রহ করে জানান সদস্যের শারীরিক প্রতিবন্ধকতা আছে কি না)';
                    // $messages["members.{$index}.physical_disability_percentage.required"] = 'Please enter the percentage of physical disability for the member. (অনুগ্রহ করে সদস্যের শারীরিক প্রতিবন্ধকতার শতাংশ উল্লেখ করুন)';
                    $messages["members.{$index}.aadhaar.required"] = 'Member Aadhaar number is required.';
                    $messages["members.{$index}.aadhaar.regex"] = 'Member Aadhaar must be exactly 12 digits and cannot start with zero.';
                    $messages["members.{$index}.epic_no.required"] = 'Member Voter ID (EPIC) is required.';
                    $messages["members.{$index}.epic_no.regex"] = 'Member Voter ID (EPIC) format is invalid (e.g. ABC1234567).';
                    $messages["members.{$index}.assembly_constituency.required"] = 'Member Assembly Constituency is required.';
                    $messages["members.{$index}.part_no.required"] = 'Member Part Number of Electoral Roll is required.';
                    $messages["members.{$index}.part_no.regex"] = 'Member Part Number must be numeric.';
                    $messages["members.{$index}.contact_no.required"] = 'Contact number is required for adult members.';
                    $messages["members.{$index}.contact_no.regex"] = 'Contact number must be exactly 10 digits and start with 6, 7, 8, or 9.';
                    if ($this->isMemberFemale25to60($index)) {
                        $messages["members.{$index}.applying_for_ay.required"] = 'Please select if member is applying for Annapurna Yojana.';
                    }
                    $messages["members.{$index}.bank_name.required"] = 'Bank Name is required for adult members (18+).';
                    $messages["members.{$index}.bank_name.regex"] = 'Bank Name should contain alphanumeric characters only.';
                    $messages["members.{$index}.acc_no.required"] = 'Account Number is required for adult members (18+).';
                    $messages["members.{$index}.acc_no.digits_between"] = 'Account Number must be 9 to 18 digits.';
                    $messages["members.{$index}.ifsc.required"] = 'IFSC Code is required for adult members (18+).';
                    $messages["members.{$index}.ifsc.size"] = 'IFSC Code must be exactly 11 characters.';
                    $messages["members.{$index}.ifsc.regex"] = 'IFSC Code format is invalid (e.g. SBIN0001234).';

                    $messages["uploadedDocuments.1050_member_{$index}.required"] = 'Member Aadhaar card document upload is required.';
                    $messages["uploadedDocuments.104_member_{$index}.required"] = 'Member Bank passbook document upload is required.';
                    $messages["uploadedDocuments.102_member_{$index}.required"] = 'Member Voter card (EPIC) document upload is required.';
                    $messages["uploadedDocuments.123_member_{$index}.required"] = 'Member Disability Certificate document upload is required.';
                }
            } elseif ($section === 'ration_subsidy') {
                if ($this->activeMemberIndex === 0) {
                    $messages['formData.has_digital_ration_card.required'] = 'Ration card selection is required.';
                    // $messages['formData.is_lifting_ration.required'] = 'Ration lifting status selection is required.';
                    $messages['formData.ration_card_type.required'] = 'Ration card type is required.';
                    // $messages['formData.hof_ration_card_id.required'] = 'Ration card Household ID is required In Previous Tab.';
                    // $messages['formData.hof_ration_card_id.regex'] = 'Ration card Household ID must be between 8 and 10 digits.';
                    // $messages['uploadedDocuments.105_hof.required'] = 'HOF Digital Ration Card document upload is required.';
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $messages["members.{$index}.has_digital_ration_card.required"] = 'Ration card selection is required for member.';
                    $messages["members.{$index}.ration_card_no.required"] = 'Ration card number is required.';
                    $messages["members.{$index}.ration_card_type.required"] = 'Ration card type is required.';
                    // $messages["uploadedDocuments.105_member_{$index}.required"] = 'Member Digital Ration Card document upload is required.';
                }
            } elseif ($section === 'assets') {
                if ($this->activeMemberIndex === 0) {
                    $messages['formData.has_pucca_rooms.required'] = 'House size selection is required.';
                    $messages['formData.owns_land.required'] = 'Land ownership selection is required.';
                    $messages['formData.land_size_decimals.required'] = 'Please specify the size of land in decimals.';
                    $messages['formData.land_size_decimals.numeric'] = 'Land size must be a valid number.';
                    $messages['formData.land_size_decimals.min'] = 'Land size must be at least 0.01 decimals.';
                    $messages['formData.land_size_decimals.regex'] = 'Land size can have up to 5 decimal places.';
                    $messages['formData.owns_4_wheeler.required'] = '4-wheeler ownership selection is required.';
                    $messages['formData.has_health_insurance.required'] = 'Health insurance selection is required.';
                    $messages['formData.health_insurance_type.required'] = 'Health insurance type selection is required.';
                    $messages['formData.swasthya_sathi_urn.required'] = 'Swasthya Sathi URN is required when Government insurance is selected.';
                    $messages['formData.health_insurance_premium.required'] = 'Health insurance premium is required.';
                    $messages['formData.health_insurance_premium.regex'] = 'Health insurance premium must have at most 2 decimal places.';
                    $messages['formData.health_insurance_sum_assured.required'] = 'Health insurance sum assured is required.';
                    $messages['formData.health_insurance_sum_assured.gt'] = 'Sum assured must be greater than the annual premium.';
                    $messages['formData.health_insurance_sum_assured.regex'] = 'Sum assured must have at most 2 decimal places.';
                    $messages['formData.num_vehicles.required'] = 'Please enter number of vehicles.';
                    $messages['formData.num_vehicles.min'] = 'Number of vehicles must be at least 1.';
                    $messages['formData.num_vehicles.max'] = 'Number of vehicles cannot exceed 10.';
                    // $messages['uploadedDocuments.108_hof.required'] = 'HOF Land documents upload is required.';
                    // $messages['uploadedDocuments.107_hof.required'] = 'HOF Health insurance document upload is required.';

                    foreach ($this->formData['vehicles'] ?? [] as $vi => $vehicle) {
                        $messages["formData.vehicles.{$vi}.reg_no.required"] = 'Registration number for Vehicle ' . ($vi + 1) . ' is required.';
                        $messages["formData.vehicles.{$vi}.reg_no.alpha_num"] = 'Registration number for Vehicle ' . ($vi + 1) . ' must be alphanumeric.';
                        $messages["formData.vehicles.{$vi}.reg_no.min"] = 'Registration number for Vehicle ' . ($vi + 1) . ' must be at least 6 characters.';
                        $messages["formData.vehicles.{$vi}.reg_no.max"] = 'Registration number for Vehicle ' . ($vi + 1) . ' must not exceed 11 characters.';
                        $messages["formData.vehicles.{$vi}.model.required"] = 'Model name for Vehicle ' . ($vi + 1) . ' is required.';
                        $messages["formData.vehicles.{$vi}.model.max"] = 'Model name for Vehicle ' . ($vi + 1) . ' must not exceed 50 characters.';
                    }
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $messages["members.{$index}.has_health_insurance.required"] = 'Health insurance selection is required.';
                    $messages["members.{$index}.health_insurance_type.required"] = 'Health insurance type selection is required.';
                    $messages["members.{$index}.swasthya_sathi_urn.required"] = 'Swasthya Sathi URN is required when Government insurance is selected.';
                    $messages["members.{$index}.health_insurance_premium.required"] = 'Health insurance premium is required.';
                    $messages["members.{$index}.health_insurance_premium.regex"] = 'Premium must have at most 2 decimal places.';
                    $messages["members.{$index}.health_insurance_sum_assured.required"] = 'Sum assured is required.';
                    $messages["members.{$index}.health_insurance_sum_assured.gt"] = 'Sum assured must be greater than the premium.';
                    $messages["members.{$index}.health_insurance_sum_assured.regex"] = 'Sum assured must have at most 2 decimal places.';
                    // $messages["uploadedDocuments.107_member_{$index}.required"] = 'Member Health insurance document upload is required.';
                }
            } elseif ($section === 'income_profession') {
                if ($this->activeMemberIndex === 0) {
                    $messages['formData.pays_tax.required'] = 'Income Tax payment selection is required.';
                    $messages['formData.total_annual_income.required'] = 'Annual Income is required.';
                    $messages['formData.total_annual_income.numeric'] = 'Annual Income must be a number.';
                    $messages['formData.total_annual_income.min'] = 'Annual Income must be positive.';
                    $messages['formData.total_annual_income.max'] = 'Annual Income must not exceed 100,000,000.';
                    $messages['formData.has_pan_card.required'] = 'Please select if HOF has a PAN Card.';
                    $messages['formData.hof_pan_name.required'] = 'Name on PAN Card is required.';
                    $messages['formData.hof_pan_name.regex'] = 'Name on PAN Card should contain letters, spaces, dots, and hyphens only.';
                    $messages['formData.hof_pan_no.required'] = 'PAN Card Number is required.';
                    $messages['formData.hof_pan_no.regex'] = 'HOF PAN format is invalid (e.g. ABCDE1234F).';
                    $messages['formData.has_constitutional_post.required'] = 'Please select if HOF holds any constitutional post.';
                    $messages['formData.constitutional_post_details.required'] = 'Constitutional post details are required.';
                    $messages['formData.constitutional_post_details.regex'] = 'Member number must contain digits only.';
                    $messages['formData.has_gst_reg.required'] = 'Please select if HOF is registered under GST.';
                    $messages['formData.gstin.required'] = 'GSTIN is required.';
                    $messages['formData.gstin.regex'] = 'GSTIN format is invalid (e.g. 19ABCDE1234F1Z5).';
                    $messages['formData.has_pensioner.required'] = 'Please select if HOF is a government pensioner.';
                    $messages['formData.pensioner_details.required'] = 'Government pensioner details are required.';
                    $messages['formData.hof_literate_status.required'] = 'Literacy status of HOF is required.';
                    $messages['formData.hof_highest_qualification.required'] = 'Highest Educational Qualification of HOF is required.';
                    // $messages['uploadedDocuments.103_hof.required'] = 'HOF PAN card document upload is required.';
                    $messages['uploadedDocuments.113_hof.required'] = 'HOF Pension document upload is required.';
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $messages["members.{$index}.has_pan_card.required"] = 'Please select if member has a PAN Card.';
                    $messages["members.{$index}.pan_name.required"] = 'Member Name on PAN Card is required.';
                    $messages["members.{$index}.pan_name.regex"] = 'Member Name on PAN Card should contain letters, spaces, dots, and hyphens only.';
                    $messages["members.{$index}.pan_no.required"] = 'Member PAN Card Number is required.';
                    $messages["members.{$index}.pan_no.regex"] = 'Member PAN format is invalid (e.g. ABCDE1234F).';
                    $messages["members.{$index}.literate_status.required"] = 'Literacy status of member is required.';
                    // $messages["uploadedDocuments.103_member_{$index}.required"] = 'Member PAN card document upload is required.';
                }
            } elseif ($section === 'other_docs') {
                if ($this->activeMemberIndex === 0) {
                    $messages['formData.hof_caa_applied.required'] = 'Please select whether you have applied under CAA.';
                    $messages['formData.hof_caa_applied.in'] = 'CAA selection must be Yes or No.';
                    $messages['formData.hof_sir_tribunal_pending.required'] = 'Please select whether a case is pending in SIR 2026 Tribunal.';
                    $messages['formData.hof_sir_tribunal_pending.in'] = 'SIR Tribunal selection must be Yes, No, or Not applicable.';
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $messages["members.{$index}.caa_applied.required"] = 'Please select whether member has applied under CAA.';
                    $messages["members.{$index}.caa_applied.in"] = 'CAA selection must be Yes or No.';
                    $messages["members.{$index}.sir_tribunal_pending.required"] = 'Please select whether a case is pending in SIR 2026 Tribunal for this member.';
                    $messages["members.{$index}.sir_tribunal_pending.in"] = 'SIR Tribunal selection must be Yes, No, or Not applicable.';
                }
            } elseif ($section === 'social_dependents') {
                if ($this->activeMemberIndex > 0) {
                    $index = $this->activeMemberIndex - 1;
                    $messages["members.{$index}.school_grade.required"] = 'Please select the Class/Grade.';
                    $messages["members.{$index}.school_name.required"] = 'Please enter the School Name.';
                    $messages["members.{$index}.school_type.required"] = 'Please select the School Type.';
                    $messages["members.{$index}.school_type_other.required"] = 'Please enter the School Type Name.';
                    $messages["members.{$index}.vaccination_status.required"] = 'Vaccination status selection is required.';
                    $messages["members.{$index}.vaccination_card_id.required"] = 'Vaccination Card ID is required.';
                    $messages["members.{$index}.vaccination_skip_reason_or_date.required"] = 'Last vaccination date or skip reason is required.';
                    $messages["uploadedDocuments.109_member_{$index}.required"] = 'Member Vaccination card document upload is required.';
                }
            } elseif ($section === 'gov_benefits') {
                if ($this->activeMemberIndex === 0) {
                    $messages['formData.hof_has_dbt_benefits.required'] = 'Please select if HOF receives DBT benefits.';
                    foreach ($this->formData['hof_dbt_benefits'] ?? [] as $i => $benefit) {
                        $messages["formData.hof_dbt_benefits.{$i}.scheme_name.required"] = 'Please select a scheme name for HOF scheme row ' . ($i + 1) . '.';
                    }
                } else {
                    $index = $this->activeMemberIndex - 1;
                    $messages["members.{$index}.has_dbt_benefits.required"] = 'Please select if member receives DBT benefits.';
                    foreach ($this->members[$index]['dbt_benefits'] ?? [] as $i => $benefit) {
                        $messages["members.{$index}.dbt_benefits.{$i}.scheme_name.required"] = 'Please select a scheme name for member scheme row ' . ($i + 1) . '.';
                    }
                }
            }
        } else {
            // Full Form validation messages on Submit
            $messages = [
                'formData.hof_name.required' => 'Head of Family name is required.',
                'formData.hof_name.min' => 'HOF name must be at least 2 characters.',
                'formData.hof_name.max' => 'HOF name must not exceed 100 characters.',
                'formData.hof_name.regex' => 'Name should contain letters, spaces, dots, and hyphens only.',
                'formData.hof_dob.required' => 'HOF Date of Birth is required.',
                'formData.hof_dob.before_or_equal' => 'Date of Birth must be in the past or today.',
                'formData.hof_gender.required' => 'HOF Gender is required.',
                'formData.hof_gender.in' => 'HOF Gender must be Male, Female, or Other.',
                'formData.hof_applying_for_ay.required' => 'Please select if HOF is applying for Annapurna Yojana.',
                'formData.contact_no.required' => 'Contact number is required.',
                'formData.contact_no.regex' => 'Contact number must be exactly 10 digits and start with 6, 7, 8, or 9.',
                'formData.district_id.required' => 'District is required.',
                'formData.rural_urban.required' => 'Rural/Urban area selection is required.',
                'formData.blockurban.required' => 'Block/Municipality is required.',
                'formData.gpward.required' => 'GP/Ward is required.',
                'formData.village_town.required' => 'Village/Town/City is required.',
                'formData.police_station.required' => 'Police Station is required.',
                'formData.post_office.required' => 'Post Office is required.',
                'formData.pincode.required' => 'Pincode is required.',
                'formData.pincode.digits' => 'Pincode must be exactly 6 digits.',
                'formData.hof_aadhaar.required' => 'HOF Aadhaar number is required.',
                'formData.hof_aadhaar.regex' => 'Aadhaar must be exactly 12 digits and cannot start with zero.',
                'formData.has_digital_ration_card.required' => 'Ration card selection is required.',
                // 'formData.is_lifting_ration.required' => 'Ration lifting status selection is required.',
                'formData.ration_card_type.required' => 'Ration card type is required.',
                // 'formData.hof_ration_card_id.required' => 'Ration card Household ID is required.',
                // 'formData.hof_ration_card_id.regex' => 'Ration card Household ID must be between 8 and 10 digits.',
                'formData.hof_bank_name.required' => 'HOF Bank Name is required.',
                'formData.hof_bank_name.regex' => 'Bank Name should contain alphanumeric characters only.',
                'formData.hof_acc_no.required' => 'HOF Account Number is required.',
                'formData.hof_acc_no.digits_between' => 'Account Number must be 9 to 18 digits.',
                'formData.hof_ifsc.required' => 'HOF IFSC Code is required.',
                'formData.hof_ifsc.size' => 'IFSC Code must be exactly 11 characters.',
                'formData.hof_ifsc.regex' => 'IFSC format is invalid (e.g. SBIN0001234).',
                'formData.has_pan_card.required' => 'Please select if HOF has a PAN Card.',
                'formData.hof_pan_name.required' => 'Name on PAN Card is required.',
                'formData.hof_pan_name.regex' => 'Name on PAN Card should contain letters, spaces, dots, and hyphens only.',
                'formData.hof_pan_no.required' => 'PAN Card Number is required.',
                'formData.hof_pan_no.regex' => 'PAN format is invalid (e.g. ABCDE1234F).',
                'formData.hof_epic_no.required' => 'HOF Voter ID (EPIC) is required.',
                'formData.hof_epic_no.regex' => 'Voter ID (EPIC) format is invalid (e.g. ABC1234567).',
                'formData.hof_assembly_constituency.required' => 'HOF Assembly Constituency is required.',
                'formData.hof_part_no.required' => 'HOF Part Number of Electoral Roll is required.',
                'formData.hof_part_no.regex' => 'HOF Part Number must be numeric.',
                'formData.has_pucca_rooms.required' => 'House size selection is required.',
                'formData.owns_land.required' => 'Land ownership selection is required.',
                'formData.land_size_decimals.required' => 'Please specify the size of land in decimals.',
                'formData.land_size_decimals.numeric' => 'Land size must be a valid number.',
                'formData.land_size_decimals.min' => 'Land size must be at least 0.01 decimals.',
                'formData.land_size_decimals.regex' => 'Land size can have up to 5 decimal places.',
                'formData.owns_4_wheeler.required' => '4-wheeler ownership selection is required.',
                'formData.has_health_insurance.required' => 'Health insurance selection is required.',
                'formData.health_insurance_type.required' => 'Health insurance type selection is required.',
                'formData.swasthya_sathi_urn.required' => 'Swasthya Sathi URN is required when Government insurance is selected.',
                'formData.health_insurance_premium.required' => 'Premium is required.',
                'formData.health_insurance_premium.regex' => 'Premium must have at most 2 decimal places.',
                'formData.health_insurance_sum_assured.required' => 'Sum assured is required.',
                'formData.health_insurance_sum_assured.gt' => 'Sum assured must be greater than the premium.',
                'formData.health_insurance_sum_assured.regex' => 'Sum assured must have at most 2 decimal places.',
                'formData.num_vehicles.required' => 'Please enter number of vehicles.',
                'formData.num_vehicles.min' => 'Number of vehicles must be at least 1.',
                'formData.num_vehicles.max' => 'Number of vehicles cannot exceed 10.',
                'formData.pays_tax.required' => 'Income Tax payment selection is required.',
                'formData.total_annual_income.required' => 'Annual Income is required.',
                'formData.total_annual_income.numeric' => 'Annual Income must be a number.',
                'formData.total_annual_income.min' => 'Annual Income must be positive.',
                'formData.total_annual_income.max' => 'Annual Income must not exceed 100,000,000.',
                'formData.has_constitutional_post.required' => 'Please select if HOF holds any constitutional post.',
                'formData.constitutional_post_details.required' => 'Constitutional post details are required.',
                'formData.constitutional_post_details.regex' => 'Member number must contain digits only.',
                'formData.has_gst_reg.required' => 'Please select if HOF is registered under GST.',
                'formData.gstin.required' => 'HOF GSTIN is required.',
                'formData.gstin.regex' => 'GSTIN format is invalid (e.g. 19ABCDE1234F1Z5).',
                'formData.has_pensioner.required' => 'Please select if HOF is a government pensioner.',
                'formData.pensioner_details.required' => 'HOF Government pensioner details are required.',
                'formData.hof_caa_applied.required' => 'Please select whether you have applied under CAA.',
                'formData.hof_caa_applied.in' => 'CAA selection must be Yes or No.',
                'formData.hof_sir_tribunal_pending.required' => 'Please select whether a case is pending in SIR 2026 Tribunal.',
                'formData.hof_sir_tribunal_pending.in' => 'SIR Tribunal selection must be Yes, No, or Not applicable.',
                'formData.hof_literate_status.required' => 'Literacy status of HOF is required.',
                'formData.hof_highest_qualification.required' => 'Highest Educational Qualification of HOF is required.',
                'formData.hof_has_dbt_benefits.required' => 'Please select if HOF receives DBT benefits.',
                'formData.agree_consent.accepted' => 'You must accept the declaration and consent.',

                'uploadedDocuments.1050_hof.required' => 'HOF Aadhaar card document upload is required.',
                // 'uploadedDocuments.104_hof.required' => 'HOF Bank passbook document upload is required since HOF is applying for AY.',
                'uploadedDocuments.102_hof.required' => 'HOF Voter card (EPIC) document upload is required.',
                // 'uploadedDocuments.105_hof.required' => 'HOF Digital Ration Card document upload is required.',
                // 'uploadedDocuments.108_hof.required' => 'HOF Land documents upload is required.',
                // 'uploadedDocuments.107_hof.required' => 'HOF Health insurance document upload is required.',
                // 'uploadedDocuments.103_hof.required' => 'HOF PAN card document upload is required.',
                'uploadedDocuments.113_hof.required' => 'HOF Pension document upload is required.',
                'uploadedDocuments.1150_hof.required' => 'HOF CAA document upload is required.',
                'uploadedDocuments.110_hof.required' => 'HOF SIR document upload is required.',
                'uploadedDocuments.115_hof.required' => 'HOF Signature document upload is required.',
                'uploadedDocuments.123_hof.required' => 'HOF Disability Certificate document upload is required.',
                'formData.category.required' => 'Category is required.',
                'formData.religion.required' => 'Religion is required.',
            ];

            // HOF cards validation messages
            foreach ($this->formData['hof_kcc_cards'] ?? [] as $ki => $card) {
                $messages["formData.hof_kcc_cards.{$ki}.type.required"] = 'Card Type selection is required for HOF Card ' . ($ki + 1) . '.';
                $messages["formData.hof_kcc_cards.{$ki}.id_no.required"] = 'Card ID Number is required for HOF Card ' . ($ki + 1) . '.';
                $messages["formData.hof_kcc_cards.{$ki}.date.before"] = 'Issue Date must be in the past for HOF Card ' . ($ki + 1) . '.';
                $messages["uploadedDocuments.114_hof_kcc_{$ki}.required"] = 'Document upload is required for HOF Card ' . ($ki + 1) . '.';
            }

            // HOF DBT messages
            foreach ($this->formData['hof_dbt_benefits'] ?? [] as $i => $benefit) {
                $messages["formData.hof_dbt_benefits.{$i}.scheme_name.required"] = 'Please select a scheme name for HOF scheme row ' . ($i + 1) . '.';
            }

            foreach ($this->members as $index => $member) {
                $messages["members.{$index}.member_type.required"] = 'Member #' . ($index + 1) . ' category is required.';
                $messages["members.{$index}.name.required"] = 'Member #' . ($index + 1) . ' name is required.';
                $messages["members.{$index}.name.min"] = 'Member #' . ($index + 1) . ' name must be at least 2 characters.';
                $messages["members.{$index}.name.max"] = 'Member #' . ($index + 1) . ' name must not exceed 100 characters.';
                $messages["members.{$index}.name.regex"] = 'Member #' . ($index + 1) . ' name should contain letters, spaces, dots, and hyphens only.';
                $messages["members.{$index}.physical_disability.required"] = 'Member #' . ($index + 1) . ' Physical Disability Yes/No is required.';
                $messages["members.{$index}.physical_disability.in"] = 'Member #' . ($index + 1) . ' Physical Disability must be Yes or No.';
                // $messages["members.{$index}.physical_disability_percentage.required"] = 'Member #' . ($index + 1) . ' Physical Disability Percentage is required when Yes is selected.';
                // $messages["members.{$index}.physical_disability_percentage.numeric"] = 'Member #' . ($index + 1) . ' Percentage must be a number.';
                $messages["members.{$index}.dob.required"] = 'Member #' . ($index + 1) . ' DOB is required.';
                $messages["members.{$index}.dob.before_or_equal"] = 'Member #' . ($index + 1) . ' Date of Birth must be in the past or today.';
                $messages["members.{$index}.gender.required"] = 'Member #' . ($index + 1) . ' Gender is required.';
                $messages["members.{$index}.relation.required"] = 'Member #' . ($index + 1) . ' Relation is required.';
                $messages["members.{$index}.religion.required"] = 'Member #' . ($index + 1) . ' Religion is required.';
                $messages["members.{$index}.aadhaar.required"] = 'Member #' . ($index + 1) . ' Aadhaar number is required.';
                $messages["members.{$index}.aadhaar.regex"] = 'Member #' . ($index + 1) . ' Aadhaar must be exactly 12 digits and cannot start with zero.';
                $messages["members.{$index}.contact_no.required"] = 'Member #' . ($index + 1) . ' Contact number is required for adult members.';
                $messages["members.{$index}.contact_no.regex"] = 'Member #' . ($index + 1) . ' Contact number must be exactly 10 digits and start with 6, 7, 8, or 9.';
                $messages["members.{$index}.has_health_insurance.required"] = 'Member #' . ($index + 1) . ' health insurance selection is required.';
                $messages["members.{$index}.health_insurance_type.required"] = 'Member #' . ($index + 1) . ' health insurance type selection is required.';
                $messages["members.{$index}.swasthya_sathi_urn.required"] = 'Member #' . ($index + 1) . ' Swasthya Sathi URN is required when Government insurance is selected.';
                $messages["members.{$index}.health_insurance_premium.required"] = 'Member #' . ($index + 1) . ' premium is required.';
                $messages["members.{$index}.health_insurance_premium.regex"] = 'Member #' . ($index + 1) . ' premium must have at most 2 decimal places.';
                $messages["members.{$index}.health_insurance_sum_assured.required"] = 'Member #' . ($index + 1) . ' sum assured is required.';
                $messages["members.{$index}.health_insurance_sum_assured.gt"] = 'Member #' . ($index + 1) . ' sum assured must be greater than the premium.';
                $messages["members.{$index}.health_insurance_sum_assured.regex"] = 'Member #' . ($index + 1) . ' sum assured must have at most 2 decimal places.';
                $messages["members.{$index}.epic_no.required"] = 'Member #' . ($index + 1) . ' Voter ID (EPIC) is required.';
                $messages["members.{$index}.epic_no.regex"] = 'Member #' . ($index + 1) . ' Voter ID (EPIC) format is invalid (e.g. ABC1234567).';
                $messages["members.{$index}.has_pan_card.required"] = 'Member #' . ($index + 1) . ' PAN Card selection is required.';
                $messages["members.{$index}.pan_name.required"] = 'Member #' . ($index + 1) . ' Name on PAN Card is required.';
                $messages["members.{$index}.pan_name.regex"] = 'Member #' . ($index + 1) . ' Name on PAN Card should contain letters, spaces, dots, and hyphens only.';
                $messages["members.{$index}.pan_no.required"] = 'Member #' . ($index + 1) . ' PAN Card Number is required.';
                $messages["members.{$index}.pan_no.regex"] = 'Member #' . ($index + 1) . ' PAN format is invalid (e.g. ABCDE1234F).';
                $messages["members.{$index}.has_digital_ration_card.required"] = 'Ration card selection is required for Member #' . ($index + 1) . '.';
                $messages["members.{$index}.ration_card_no.required"] = 'Ration card number is required for Member #' . ($index + 1) . '.';
                $messages["members.{$index}.ration_card_type.required"] = 'Ration card type is required for Member #' . ($index + 1) . '.';
                $messages["members.{$index}.caa_status.required"] = 'CAA status is required for Member #' . ($index + 1) . '.';
                $messages["members.{$index}.caa_app_no.required"] = 'CAA application number is required for Member #' . ($index + 1) . '.';
                $messages["members.{$index}.caa_cert_no.required"] = 'CAA certificate number is required for Member #' . ($index + 1) . '.';
                $messages["members.{$index}.sir_status.required"] = 'SIR status is required for Member #' . ($index + 1) . '.';
                $messages["members.{$index}.sir_case_details.required"] = 'SIR case details are required for Member #' . ($index + 1) . '.';
                $messages["members.{$index}.literate_status.required"] = 'Literacy status is required for Member #' . ($index + 1) . '.';
                $messages["members.{$index}.has_dbt_benefits.required"] = 'DBT benefits selection is required for Member #' . ($index + 1) . '.';
                $messages["members.{$index}.bank_name.required"] = 'Member #' . ($index + 1) . ' bank name is required since they are applying for AY.';
                $messages["members.{$index}.bank_name.regex"] = 'Bank Name should contain alphanumeric characters only.';
                $messages["members.{$index}.acc_no.required"] = 'Member #' . ($index + 1) . ' account number is required since they are applying for AY.';
                $messages["members.{$index}.acc_no.digits_between"] = 'Account Number must be 9 to 18 digits.';
                $messages["members.{$index}.ifsc.required"] = 'Member #' . ($index + 1) . ' bank account number is required since they are applying for AY.';
                $messages["members.{$index}.ifsc.size"] = 'Member #' . ($index + 1) . ' IFSC must be exactly 11 characters.';
                $messages["members.{$index}.ifsc.regex"] = 'Member #' . ($index + 1) . ' IFSC format is invalid (e.g. SBIN0001234).';
                $messages["members.{$index}.assembly_constituency.required"] = 'Member #' . ($index + 1) . ' Assembly Constituency is required.';
                $messages["members.{$index}.part_no.required"] = 'Member #' . ($index + 1) . ' Part Number of Electoral Roll is required.';
                $messages["members.{$index}.part_no.regex"] = 'Member #' . ($index + 1) . ' Part Number must be numeric.';
                if ($this->isMemberFemale25to60($index)) {
                    $messages["members.{$index}.applying_for_ay.required"] = 'Please select if Member #' . ($index + 1) . ' is applying for Annapurna Yojana.';
                }

                $messages["uploadedDocuments.1050_member_{$index}.required"] = 'Member #' . ($index + 1) . ' Aadhaar card document upload is required.';
                // $messages["uploadedDocuments.104_member_{$index}.required"] = 'Member #'.($index + 1).' Bank passbook document upload is required.';
                $messages["uploadedDocuments.102_member_{$index}.required"] = 'Member #' . ($index + 1) . ' Voter card (EPIC) document upload is required.';
                // $messages["uploadedDocuments.105_member_{$index}.required"] = 'Member #'.($index + 1).' Digital Ration Card document upload is required.';
                // $messages["uploadedDocuments.103_member_{$index}.required"] = 'Member #'.($index + 1).' PAN card document upload is required.';
                // $messages["uploadedDocuments.107_member_{$index}.required"] = 'Member #'.($index + 1).' Health insurance document upload is required.';
                $messages["uploadedDocuments.1150_member_{$index}.required"] = 'Member #' . ($index + 1) . ' CAA document upload is required.';
                $messages["uploadedDocuments.110_member_{$index}.required"] = 'Member #' . ($index + 1) . ' SIR document upload is required.';
                $messages["uploadedDocuments.123_member_{$index}.required"] = 'Member #' . ($index + 1) . ' Disability Certificate document upload is required.';

                foreach ($member['kcc_cards'] ?? [] as $ki => $card) {
                    $messages["members.{$index}.kcc_cards.{$ki}.type.required"] = 'Card Type selection is required for Member #' . ($index + 1) . ' Card ' . ($ki + 1) . '.';
                    $messages["members.{$index}.kcc_cards.{$ki}.id_no.required"] = 'Card ID Number is required for Member #' . ($index + 1) . ' Card ' . ($ki + 1) . '.';
                    $messages["members.{$index}.kcc_cards.{$ki}.date.before"] = 'Issue Date must be in the past for Member #' . ($index + 1) . ' Card ' . ($ki + 1) . '.';
                    $messages["uploadedDocuments.114_member_{$index}_kcc_{$ki}.required"] = 'Document upload is required for Member #' . ($index + 1) . ' Card ' . ($ki + 1) . '.';
                }

                foreach ($member['dbt_benefits'] ?? [] as $i => $benefit) {
                    $messages["members.{$index}.dbt_benefits.{$i}.scheme_name.required"] = 'Please select a scheme name for Member #' . ($index + 1) . ' scheme row ' . ($i + 1) . '.';
                }

                // Child specific messages
                $messages["members.{$index}.school_grade.required"] = 'Please select the Class/Grade for child Member #' . ($index + 1) . '.';
                $messages["members.{$index}.school_name.required"] = 'Please enter the School Name for child Member #' . ($index + 1) . '.';
                $messages["members.{$index}.school_type.required"] = 'Please select the School Type for child Member #' . ($index + 1) . '.';
                $messages["members.{$index}.school_type_other.required"] = 'Please enter the School Type Name for child Member #' . ($index + 1) . '.';
                $messages["members.{$index}.vaccination_status.required"] = 'Vaccination status selection is required for child Member #' . ($index + 1) . '.';
                $messages["members.{$index}.vaccination_card_id.required"] = 'Vaccination Card ID is required for child Member #' . ($index + 1) . '.';
                $messages["members.{$index}.vaccination_skip_reason_or_date.required"] = 'Last vaccination date or skip reason is required for child Member #' . ($index + 1) . '.';
                $messages["uploadedDocuments.109_member_{$index}.required"] = 'Child Member #' . ($index + 1) . ' Vaccination card document upload is required.';
            }
        }

        return $messages;
    }

    private function getValidationRulesFromJson(): array
    {
        $path = public_path('js/masterData.json');
        if (file_exists($path)) {
            $data = json_decode(file_get_contents($path), true);

            return $data['validationRules'] ?? [];
        }

        return [];
    }

}
