-- Tracking visibility: one rule, used by save_tracking() (status changes), by Laravel for
-- notifications and single trackings (tracking_can_access), and mirrored by Laravel's list
-- query (Tracking::scopeVisibleTo, which reads tracking_scope).
--
-- A tracking belongs to two companies:
--   trackings.company_id         the track set's company (e.g. PT Kuda Liar, external)
--   ars_branch -> branch company where the work is done (e.g. AJL, internal)
--
-- Internal user, by roles.tracking_access of their membership:
--   company  trackings whose ars_branch belongs to the membership's company
--   branch   trackings at users_detail.branch_id
--   own      only trackings assigned to / created by them
-- External user (membership in trackings.company_id):
--   own      their trackings; branch / company: all trackings of their company
-- Always: assigned to / created by you (within a company you belong to).
-- Trackings without ars_branch: only "company" level of trackings.company_id.

-- The user's membership in one company and what it lets them reach.
CREATE OR REPLACE FUNCTION public.tracking_scope(p_user_id bigint, p_company_id bigint)
 RETURNS TABLE(company_id bigint, user_type varchar, role_id bigint, access_level varchar, branch_id bigint, branch_ids bigint[])
 LANGUAGE sql
 STABLE
AS $function$
    SELECT ud.company_id,
           u.user_type::varchar,
           ud.role_id,
           COALESCE(r.tracking_access, 'own')::varchar,
           ud.branch_id,
           CASE
               WHEN u.user_type = 'external' THEN ARRAY[]::bigint[]
               WHEN r.tracking_access = 'company' THEN
                   ARRAY(SELECT b.id FROM public.branches b WHERE b.company_id = ud.company_id ORDER BY b.id)
               WHEN ud.branch_id IS NOT NULL THEN ARRAY[ud.branch_id]
               ELSE ARRAY[]::bigint[]
           END
    FROM public.users_detail ud
    JOIN public.users u ON u.id = ud.user_id AND u.deleted_at IS NULL AND u.is_active
    JOIN public.roles r ON r.id = ud.role_id AND r.deleted = false
    WHERE ud.user_id = p_user_id
      AND ud.company_id = p_company_id
      AND ud.deleted_at IS NULL
$function$
;

-- May this user see / act on this tracking? Also returns the membership that grants it
-- (its company and role: the role is what allowed_roles is checked against).
-- Memberships tried in order: p_company_id (the company the user is working in, i.e. the
-- navbar company in the app) when it is one of the tracking's two companies, then the
-- branch's company, then the tracking's own company.
DROP FUNCTION IF EXISTS public.tracking_can_access(bigint, bigint);
CREATE OR REPLACE FUNCTION public.tracking_can_access(p_user_id bigint, p_tracking_id bigint, p_company_id bigint DEFAULT NULL)
 RETURNS TABLE(allowed boolean, company_id bigint, role_id bigint)
 LANGUAGE plpgsql
 STABLE
AS $function$
DECLARE
    t public.trackings%ROWTYPE;
    v_branch_company bigint;
    v_mine boolean;
    s record;
BEGIN
    SELECT * INTO t FROM public.trackings WHERE id = p_tracking_id AND deleted_at IS NULL;
    IF NOT FOUND THEN
        RETURN QUERY SELECT false, NULL::bigint, NULL::bigint;
        RETURN;
    END IF;

    SELECT b.company_id INTO v_branch_company FROM public.branches b WHERE b.id = t.ars_branch_id;
    v_mine := t.assigned_to = p_user_id OR t.created_by = p_user_id;

    FOR s IN
        SELECT z.* FROM (
            SELECT DISTINCT ON (c.company) sc.*, c.ord
            FROM (VALUES
                    (CASE WHEN p_company_id IN (v_branch_company, t.company_id) THEN p_company_id END, 0),
                    (v_branch_company, 1),
                    (t.company_id, 2)) AS c(company, ord)
            CROSS JOIN LATERAL public.tracking_scope(p_user_id, c.company) sc
            WHERE c.company IS NOT NULL
            ORDER BY c.company, c.ord
        ) z
        ORDER BY z.ord
    LOOP
        IF s.user_type = 'external' THEN
            IF s.company_id = t.company_id AND (s.access_level <> 'own' OR v_mine) THEN
                RETURN QUERY SELECT true, s.company_id, s.role_id;
                RETURN;
            END IF;
        ELSIF v_mine
           OR (s.access_level <> 'own' AND t.ars_branch_id = ANY(s.branch_ids))
           OR (s.access_level = 'company' AND t.ars_branch_id IS NULL AND s.company_id = t.company_id) THEN
            RETURN QUERY SELECT true, s.company_id, s.role_id;
            RETURN;
        END IF;
    END LOOP;

    RETURN QUERY SELECT false, NULL::bigint, NULL::bigint;
END;
$function$
;
