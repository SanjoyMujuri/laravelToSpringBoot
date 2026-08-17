-- FUNCTION: dbt_apy.reject_verify_priority_applications

DROP FUNCTION IF EXISTS dbt_apy.reject_verify_priority_applications(uuid, uuid, text, integer, integer, smallint, integer, text, uuid, integer, integer, integer, text, integer);

CREATE OR REPLACE FUNCTION dbt_apy.reject_verify_priority_applications(
	p_member_id uuid,
	p_family_id uuid,
	p_remarks text,
	p_lgd_district_code integer,
	p_user_id integer,
	p_dist_code smallint,
	p_local_body_code integer,
	p_ip_address text,
	p_tmp_application_id uuid,
	p_member_lgd_district_code integer,
	p_app_serial integer,
	p_family_serial integer,
	p_in_op_type text,
	p_in_nxt_level_role_id integer)
    RETURNS integer
    LANGUAGE 'plpgsql'
    COST 100
    VOLATILE PARALLEL UNSAFE
AS $BODY$
DECLARE
    v_rows_updated integer;
BEGIN

    --------------------------------------------------------------------
    -- Update member status
    --------------------------------------------------------------------
    UPDATE dbt_apy.family_members
    SET
        next_level_role_id = p_in_nxt_level_role_id,
        application_status = p_in_op_type,
		updated_by = p_user_id,
		updated_at = NOW()
    WHERE lgd_district_code = p_lgd_district_code
      	AND family_id = p_family_id
      	AND is_deleted = false
      	AND created_by_dist_code = p_lgd_district_code
		AND id = p_member_id;

    GET DIAGNOSTICS v_rows_updated = ROW_COUNT;

    --------------------------------------------------------------------
    -- No record updated
    --------------------------------------------------------------------
    IF v_rows_updated = 0 THEN
        RAISE NOTICE
            'No matching member found or already processed. Member ID: %, Family ID: %',
            p_member_id,
            p_family_id;

        RETURN 0;
    END IF;

    --------------------------------------------------------------------
    -- Insert audit log
    --------------------------------------------------------------------
    INSERT INTO dbt_apy.accept_reject_info
    (
        tmp_application_id,
        lgd_district_code,
        created_by_dist_code,
        created_by_local_body_code,
        op_type,
        user_id,
        remarks,
        ip_address,
        app_serial,
        family_serial,
        family_id,
        member_id,
		created_at
    )
    VALUES
    (
        p_tmp_application_id,
        p_member_lgd_district_code,
        p_dist_code,
        p_local_body_code,
        p_in_op_type,
        p_user_id,
        p_remarks,
        p_ip_address,
        p_app_serial,
        p_family_serial,
        p_family_id,
        p_member_id,
		NOW()
    );

    --------------------------------------------------------------------
    -- Success
    --------------------------------------------------------------------
    RETURN 1;

EXCEPTION
    WHEN OTHERS THEN
        RAISE EXCEPTION
            'Function reject_verify_priority_applications failed. SQLSTATE: %, Error: %',
            SQLSTATE,
            SQLERRM;
END;
$BODY$;

ALTER FUNCTION dbt_apy.reject_verify_priority_applications(uuid, uuid, text, integer, integer, smallint, integer, text, uuid, integer, integer, integer, text, integer)
    OWNER TO postgres;
