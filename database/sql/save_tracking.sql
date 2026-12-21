-- save_tracking: insert a new tracking, or change the status of an existing one.
-- (Was create_tracking; renamed. After installing this, the old one can go:
--   DROP FUNCTION IF EXISTS public.create_tracking(int8, int8, int8, jsonb, varchar);)
-- Editing tracking data (VIN, customer, ...) is update_tracking().
--
--   p_tracking_id = 0   insert. p_data holds the tracking fields, plus
--                         company_id  the internal company doing the work (companies.company_type = 'internal')
--                         branch_id   a branch of that company (required), stored in trackings.ars_branch_id
--                       The TRC number is built from that company + branch. The tracking itself
--                       belongs to the track set's company (trackings.company_id).
--                         attachment  {disk, path, original_name, mime, size}: required when the first
--                                     step has requires_attachment; stored on the first history row
--   p_tracking_id > 0   status change, only for users who may see the tracking
--                       (tracking_can_access, see tracking_access.sql). p_data:
--       action           advance | skip | approve | reject | reverse | pending | unpending
--       notes            required for reject and reverse
--       target_step_id   reverse only: earlier step to go back to
--       acting_company_id  the company the user works in (app: navbar company); its role counts
--                        first. Integrations may leave it out (branch company first).
--       attachment       optional {disk, path, original_name, mime, size}; the file itself is
--                        stored by the application before this call
--     p_trackset_id may be 0; when given it must be the tracking's track set.
--
-- Errors: RAISE EXCEPTION (SQLSTATE P0001). HINT names the form field the message belongs to.
-- current_detail_id is the last step reached: a step is completed by moving into it.

-- DROP FUNCTION public.save_tracking(int8, int8, int8, jsonb, varchar);

CREATE OR REPLACE FUNCTION public.save_tracking(p_tracking_id bigint, p_trackset_id bigint, p_user_id bigint, p_data jsonb, p_source character varying DEFAULT 'ARS'::character varying)
 RETURNS trackings
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_trackset public.tracksets%ROWTYPE;
    v_first public.trackset_details%ROWTYPE;
    v_tracking public.trackings%ROWTYPE;

    v_action varchar;
    v_notes text;
    v_role_id bigint;
    v_pending boolean;
    v_current public.trackset_details%ROWTYPE;
    v_next public.trackset_details%ROWTYPE;
    v_step public.trackset_details%ROWTYPE;     -- step the history row is recorded on
    v_target public.trackset_details%ROWTYPE;
    v_back public.trackset_details%ROWTYPE;
    v_final public.trackset_details%ROWTYPE;
    v_detail_id bigint;
    v_file jsonb;
    v_branch_id bigint;
    v_branch_company_id bigint;
    v_allowed boolean;
    v_redo boolean;                              -- rejected back to the step it is on (first step)
BEGIN

    IF COALESCE(p_tracking_id, 0) = 0 THEN

        -- ============ INSERT NEW TRACKING ============

        -- Get trackset
        SELECT *
        INTO v_trackset
        FROM public.tracksets
        WHERE id = p_trackset_id
          AND deleted_at IS NULL;

        IF NOT FOUND THEN
            RAISE EXCEPTION 'Track set not found.' USING HINT = 'trackset_id';
        END IF;

        -- Get first step based on sequence
        SELECT *
        INTO v_first
        FROM public.trackset_details
        WHERE trackset_id = p_trackset_id
          AND deleted_at IS NULL
        ORDER BY sequence ASC, id ASC
        LIMIT 1;

        IF NOT FOUND THEN
            RAISE EXCEPTION 'This track set has no steps yet.' USING HINT = 'trackset_id';
        END IF;

        -- Internal company + branch doing the work: required, part of the TRC number
        v_branch_company_id := NULLIF(p_data->>'company_id', '')::BIGINT;
        v_branch_id := NULLIF(p_data->>'branch_id', '')::BIGINT;

        IF v_branch_company_id IS NULL THEN
            RAISE EXCEPTION 'Company is required.' USING HINT = 'company_id';
        END IF;
        IF NOT EXISTS (SELECT 1 FROM public.companies WHERE id = v_branch_company_id
                AND company_type = 'internal' AND deleted_at IS NULL) THEN
            RAISE EXCEPTION 'Company not found.' USING HINT = 'company_id';
        END IF;
        IF v_branch_id IS NULL THEN
            RAISE EXCEPTION 'Branch is required.' USING HINT = 'branch_id';
        END IF;
        IF NOT EXISTS (SELECT 1 FROM public.branches WHERE id = v_branch_id AND company_id = v_branch_company_id) THEN
            RAISE EXCEPTION 'Branch not found in the selected company.' USING HINT = 'branch_id';
        END IF;
        -- A partner's track set: only internal companies linked to that partner (company_details)
        IF NOT public.company_can_work_for(v_branch_company_id, v_trackset.company_id) THEN
            RAISE EXCEPTION 'This company is not linked to the track set''s company.' USING HINT = 'company_id';
        END IF;

        -- First step needs a document (e.g. supplier uploads the invoice when creating)
        IF v_first.requires_attachment AND jsonb_typeof(p_data->'attachment') IS DISTINCT FROM 'object' THEN
            RAISE EXCEPTION '"%" needs an attachment.', v_first.action USING HINT = 'attachment';
        END IF;

        INSERT INTO public.trackings (
            uuid,
            company_id,
            ars_branch_id,
            trackset_id,
            current_detail_id,
            trc_number,
            vin,
            plate_number,
            engine_number,
            reference_no,
            brand,
            unit_type,
            unit_color,
            customer_name,
            customer_address,
            customer_phone,
            assigned_to,
            est_finish_date,
            created_by,
            updated_by,
            created_at,
            updated_at
        )
        VALUES (
            gen_random_uuid(),
            v_trackset.company_id,
            v_branch_id,
            v_trackset.id,
            v_first.id,
            public.generate_trc_number(v_branch_company_id, v_branch_id, p_source),
            p_data->>'vin',
            p_data->>'plate_number',
            p_data->>'engine_number',
            p_data->>'reference_no',
            p_data->>'brand',
            p_data->>'unit_type',
            p_data->>'unit_color',
            p_data->>'customer_name',
            p_data->>'customer_address',
            p_data->>'customer_phone',
            NULLIF(p_data->>'assigned_to', '')::BIGINT,
            NULLIF(p_data->>'est_finish_date', '')::DATE,
            p_user_id,
            p_user_id,
            NOW(),
            NOW()
        )
        RETURNING * INTO v_tracking;

        -- INSERT INITIAL HISTORY
        INSERT INTO public.tracking_details (
            tracking_id,
            trackset_detail_id,
            action,
            notes,
            created_by,
            created_at
        )
        VALUES (
            v_tracking.id,
            v_first.id,
            'advance',
            'Tracking dibuat.',
            p_user_id,
            NOW()
        )
        RETURNING id INTO v_detail_id;

        -- Attachment of the first step (the file is already stored by the application)
        v_file := p_data->'attachment';
        IF jsonb_typeof(v_file) = 'object' THEN
            INSERT INTO public.tracking_attachments (tracking_detail_id, disk, path, original_name, mime, size, uploaded_by)
            VALUES (
                v_detail_id,
                COALESCE(NULLIF(v_file->>'disk', ''), 'local'),
                v_file->>'path',
                LEFT(COALESCE(v_file->>'original_name', 'attachment'), 255),
                v_file->>'mime',
                NULLIF(v_file->>'size', '')::BIGINT,
                p_user_id
            );
        END IF;

        RETURN v_tracking;
    END IF;

    -- ============ STATUS CHANGE ============

    v_action := lower(COALESCE(p_data->>'action', ''));
    v_notes := NULLIF(btrim(COALESCE(p_data->>'notes', '')), '');

    -- Lock the row so two people can't move the same tracking at once
    SELECT *
    INTO v_tracking
    FROM public.trackings
    WHERE id = p_tracking_id
      AND deleted_at IS NULL
    FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Tracking ID % not found.', p_tracking_id;
    END IF;

    IF COALESCE(p_trackset_id, 0) <> 0 AND p_trackset_id <> v_tracking.trackset_id THEN
        RAISE EXCEPTION 'Track set does not match this tracking.' USING HINT = 'trackset_id';
    END IF;

    -- Current step (may be a step deleted from the track set later)
    SELECT * INTO v_current FROM public.trackset_details WHERE id = v_tracking.current_detail_id;

    -- Access + the role that counts (the membership that grants access: branch company first)
    SELECT a.allowed, a.role_id
    INTO v_allowed, v_role_id
    FROM public.tracking_can_access(p_user_id, v_tracking.id, NULLIF(p_data->>'acting_company_id', '')::BIGINT) a;

    IF NOT COALESCE(v_allowed, false) THEN
        RAISE EXCEPTION 'Tracking ID % not found.', p_tracking_id;
    END IF;

    -- Rejected back to the step it is on (a reject to the first step): that step is redone
    SELECT COALESCE((
        SELECT ap.reject_to_detail_id = v_tracking.current_detail_id
        FROM public.tracking_details td
        JOIN public.trackset_details ap ON ap.id = td.trackset_detail_id
        WHERE td.tracking_id = v_tracking.id
          AND td.action NOT IN ('pending', 'unpending')
          AND td.deleted_at IS NULL
        ORDER BY td.created_at DESC, td.id DESC
        LIMIT 1
    ) AND (
        SELECT td.action = 'reject'
        FROM public.tracking_details td
        WHERE td.tracking_id = v_tracking.id
          AND td.action NOT IN ('pending', 'unpending')
          AND td.deleted_at IS NULL
        ORDER BY td.created_at DESC, td.id DESC
        LIMIT 1
    ), false)
    INTO v_redo;

    -- Pending = the latest pending/unpending event is "pending"
    SELECT COALESCE((
        SELECT td.action = 'pending'
        FROM public.tracking_details td
        WHERE td.tracking_id = v_tracking.id
          AND td.action IN ('pending', 'unpending')
          AND td.deleted_at IS NULL
        ORDER BY td.created_at DESC, td.id DESC
        LIMIT 1
    ), false)
    INTO v_pending;

    IF v_action IN ('advance', 'skip', 'approve', 'reject') THEN
        IF v_tracking.finished_at IS NOT NULL THEN
            RAISE EXCEPTION 'This tracking is already finished.' USING HINT = 'action';
        END IF;
        IF v_pending THEN
            RAISE EXCEPTION 'Unlock the pending status first.' USING HINT = 'action';
        END IF;

        IF v_redo THEN
            v_next := v_current;                 -- do the rejected step again
        ELSE
            SELECT *
            INTO v_next
            FROM public.trackset_details
            WHERE trackset_id = v_tracking.trackset_id
              AND deleted_at IS NULL
              AND sequence > v_current.sequence
            ORDER BY sequence ASC, id ASC
            LIMIT 1;
        END IF;

        IF v_next.id IS NULL THEN
            RAISE EXCEPTION 'There is no next step.' USING HINT = 'action';
        END IF;

        -- allowed_roles: jsonb array of role ids, empty = everyone
        IF jsonb_array_length(COALESCE(v_next.allowed_roles, '[]'::jsonb)) > 0
           AND (v_role_id IS NULL OR NOT v_next.allowed_roles @> to_jsonb(v_role_id)) THEN
            RAISE EXCEPTION 'Your role can''t move this tracking to "%".', v_next.action USING HINT = 'action';
        END IF;

        IF v_next.step_type = 'system' THEN
            RAISE EXCEPTION '"%" is filled by the system.', v_next.action USING HINT = 'action';
        END IF;

        IF (v_next.step_type = 'approval') <> (v_action IN ('approve', 'reject')) THEN
            IF v_next.step_type = 'approval' THEN
                RAISE EXCEPTION '"%" must be approved or rejected.', v_next.action USING HINT = 'action';
            END IF;
            RAISE EXCEPTION 'Approve and reject are only for approval steps.' USING HINT = 'action';
        END IF;
    END IF;

    CASE v_action
        WHEN 'advance', 'skip', 'approve' THEN
            IF v_next.requires_attachment AND jsonb_typeof(p_data->'attachment') IS DISTINCT FROM 'object' THEN
                RAISE EXCEPTION '"%" needs an attachment.', v_next.action USING HINT = 'attachment';
            END IF;

            v_step := v_next;
            UPDATE public.trackings
            SET current_detail_id = v_next.id,
                finished_at = CASE WHEN EXISTS (
                        SELECT 1 FROM public.trackset_details d
                        WHERE d.trackset_id = v_tracking.trackset_id AND d.deleted_at IS NULL
                          AND d.sequence > v_next.sequence)
                    THEN NULL ELSE NOW() END,
                updated_by = p_user_id,
                updated_at = NOW()
            WHERE id = v_tracking.id;

        WHEN 'reject' THEN
            IF v_notes IS NULL THEN
                RAISE EXCEPTION 'A reason is required to reject.' USING HINT = 'notes';
            END IF;

            -- Go back so that the reject target becomes the next step again. When the target
            -- is the first step (nothing before it), stay ON it: it is redone (see v_redo).
            SELECT * INTO v_target FROM public.trackset_details
            WHERE id = v_next.reject_to_detail_id AND deleted_at IS NULL;

            SELECT *
            INTO v_back
            FROM public.trackset_details
            WHERE trackset_id = v_tracking.trackset_id
              AND deleted_at IS NULL
              AND sequence < v_target.sequence
            ORDER BY sequence DESC, id DESC
            LIMIT 1;

            IF v_target.id IS NULL THEN
                RAISE EXCEPTION '"%" has no valid reject target.', v_next.action USING HINT = 'action';
            END IF;

            v_step := v_next;   -- recorded on the approval step that said no
            UPDATE public.trackings
            SET current_detail_id = COALESCE(v_back.id, v_target.id),
                finished_at = NULL,
                updated_by = p_user_id,
                updated_at = NOW()
            WHERE id = v_tracking.id;

        WHEN 'reverse' THEN
            SELECT *
            INTO v_target
            FROM public.trackset_details
            WHERE id = NULLIF(p_data->>'target_step_id', '')::BIGINT
              AND trackset_id = v_tracking.trackset_id
              AND deleted_at IS NULL
              AND sequence < v_current.sequence;

            IF NOT FOUND THEN
                RAISE EXCEPTION 'Pick an earlier step to go back to.' USING HINT = 'target_step_id';
            END IF;
            IF v_notes IS NULL THEN
                RAISE EXCEPTION 'A reason is required to reverse.' USING HINT = 'notes';
            END IF;

            v_step := v_target;
            UPDATE public.trackings
            SET current_detail_id = v_target.id,
                finished_at = NULL,
                updated_by = p_user_id,
                updated_at = NOW()
            WHERE id = v_tracking.id;

        WHEN 'pending' THEN
            IF v_pending THEN
                RAISE EXCEPTION 'This tracking is already pending.' USING HINT = 'action';
            END IF;
            v_step := v_current;

        WHEN 'unpending' THEN
            IF NOT v_pending THEN
                RAISE EXCEPTION 'This tracking is not pending.' USING HINT = 'action';
            END IF;
            v_step := v_current;

        ELSE
            RAISE EXCEPTION 'Unknown action.' USING HINT = 'action';
    END CASE;

    -- History row (never edited)
    INSERT INTO public.tracking_details (tracking_id, trackset_detail_id, action, notes, created_by, created_at)
    VALUES (v_tracking.id, v_step.id, v_action, v_notes, p_user_id, NOW())
    RETURNING id INTO v_detail_id;

    -- Attachment (the file is already stored by the application)
    v_file := p_data->'attachment';
    IF jsonb_typeof(v_file) = 'object' THEN
        INSERT INTO public.tracking_attachments (tracking_detail_id, disk, path, original_name, mime, size, uploaded_by)
        VALUES (
            v_detail_id,
            COALESCE(NULLIF(v_file->>'disk', ''), 'local'),
            v_file->>'path',
            LEFT(COALESCE(v_file->>'original_name', 'attachment'), 255),
            v_file->>'mime',
            NULLIF(v_file->>'size', '')::BIGINT,
            p_user_id
        );
    END IF;

    -- A final step ("Completed") closes on its own right after the step before it
    IF v_action IN ('advance', 'skip', 'approve') THEN
        SELECT *
        INTO v_final
        FROM public.trackset_details
        WHERE trackset_id = v_tracking.trackset_id
          AND deleted_at IS NULL
          AND sequence > v_next.sequence
        ORDER BY sequence ASC, id ASC
        LIMIT 1;

        IF FOUND AND v_final.step_type = 'final' THEN
            UPDATE public.trackings
            SET current_detail_id = v_final.id,
                finished_at = CASE WHEN EXISTS (
                        SELECT 1 FROM public.trackset_details d
                        WHERE d.trackset_id = v_tracking.trackset_id AND d.deleted_at IS NULL
                          AND d.sequence > v_final.sequence)
                    THEN NULL ELSE NOW() END,
                updated_by = p_user_id,
                updated_at = NOW()
            WHERE id = v_tracking.id;

            INSERT INTO public.tracking_details (tracking_id, trackset_detail_id, action, notes, created_by, created_at)
            VALUES (v_tracking.id, v_final.id, 'advance', 'Selesai otomatis.', p_user_id, NOW());
        END IF;
    END IF;

    SELECT * INTO v_tracking FROM public.trackings WHERE id = p_tracking_id;
    RETURN v_tracking;

END;
$function$
;
