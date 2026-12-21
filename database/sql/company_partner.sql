-- company_can_work_for: may this internal company do the work for a track set of that company?
-- An internal company's track set may be worked by any internal company.
-- An external (partner) company's track set only by the internal companies linked to it
-- in company_details (company_id = internal, partner_company_id = external) with is_active.
-- Used by save_tracking (new tracking) and update_tracking (branch filled in later).

CREATE OR REPLACE FUNCTION public.company_can_work_for(p_internal_company_id bigint, p_trackset_company_id bigint)
 RETURNS boolean
 LANGUAGE sql
 STABLE
AS $function$
    SELECT CASE
        WHEN c.company_type = 'internal' THEN true
        ELSE EXISTS (
            SELECT 1
            FROM public.company_details d
            WHERE d.company_id = p_internal_company_id
              AND d.partner_company_id = p_trackset_company_id
              AND d.is_active
              AND d.deleted_at IS NULL
        )
    END
    FROM public.companies c
    WHERE c.id = p_trackset_company_id
$function$
;
