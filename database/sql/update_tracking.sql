-- update_tracking: edit a tracking's data. Status changes are create_tracking().
-- The track set can't be changed here (it is fixed once the tracking exists).
-- The branch (trackings.ars_branch_id; p_data key "branch_id") is part of the TRC number,
-- so it is only set when the tracking has none yet.
-- A field that is missing or null in p_data keeps its current value.
-- Errors: RAISE EXCEPTION (SQLSTATE P0001); HINT names the form field.

-- DROP FUNCTION public.update_tracking(int8, int8, jsonb);

CREATE OR REPLACE FUNCTION public.update_tracking(p_tracking_id bigint, p_user_id bigint, p_data jsonb)
 RETURNS trackings
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_tracking public.trackings%ROWTYPE;
    v_branch_id bigint := NULLIF(p_data->>'branch_id', '')::BIGINT;
BEGIN

    SELECT *
    INTO v_tracking
    FROM public.trackings
    WHERE id = p_tracking_id
      AND deleted_at IS NULL
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Tracking ID % not found.', p_tracking_id;
    END IF;

    -- A missing branch may be filled in: it must be a branch of an internal company
    IF v_tracking.ars_branch_id IS NULL AND v_branch_id IS NOT NULL AND NOT EXISTS (
            SELECT 1 FROM public.branches b JOIN public.companies c ON c.id = b.company_id
            WHERE b.id = v_branch_id AND c.company_type = 'internal' AND c.deleted_at IS NULL) THEN
        RAISE EXCEPTION 'Branch not found.' USING HINT = 'branch_id';
    END IF;
    -- ...and its company must be linked to the tracking's company when that is a partner
    IF v_tracking.ars_branch_id IS NULL AND v_branch_id IS NOT NULL AND NOT public.company_can_work_for(
            (SELECT company_id FROM public.branches WHERE id = v_branch_id), v_tracking.company_id) THEN
        RAISE EXCEPTION 'This company is not linked to the tracking''s company.' USING HINT = 'company_id';
    END IF;

    UPDATE public.trackings
    SET
        ars_branch_id = COALESCE(ars_branch_id, v_branch_id),   -- set once, never changed
        vin = COALESCE(p_data->>'vin', vin),
        plate_number = COALESCE(p_data->>'plate_number', plate_number),
        engine_number = COALESCE(p_data->>'engine_number', engine_number),
        reference_no = COALESCE(p_data->>'reference_no', reference_no),
        brand = COALESCE(p_data->>'brand', brand),
        unit_type = COALESCE(p_data->>'unit_type', unit_type),
        unit_color = COALESCE(p_data->>'unit_color', unit_color),
        customer_name = COALESCE(p_data->>'customer_name', customer_name),
        customer_address = COALESCE(p_data->>'customer_address', customer_address),
        customer_phone = COALESCE(p_data->>'customer_phone', customer_phone),
        assigned_to = COALESCE(
            NULLIF(p_data->>'assigned_to', '')::BIGINT,
            assigned_to
        ),
        est_finish_date = COALESCE(
            NULLIF(p_data->>'est_finish_date', '')::DATE,
            est_finish_date
        ),
        updated_by = p_user_id,
        updated_at = NOW()
    WHERE id = p_tracking_id
    RETURNING * INTO v_tracking;

    RETURN v_tracking;

END;
$function$
;
