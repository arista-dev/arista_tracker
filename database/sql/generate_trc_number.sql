-- generate_trc_number: next TRC number for a company + branch, per month.
--   Format: {company code}{branch short name}/{YYMM}/{0000}, e.g. AENCKR/2612/0000
--   The counter restarts every month per company + branch and starts at 0000.
--   The month is taken in Asia/Jakarta time when p_date is not given.
--   p_source is kept for callers that pass it; the format doesn't use it.

-- Old signatures: without dropping them, CREATE OR REPLACE adds a second function next to them
DROP FUNCTION IF EXISTS public.generate_trc_number(int8, varchar, date);
DROP FUNCTION IF EXISTS public.generate_trc_number(int8, varchar);

CREATE OR REPLACE FUNCTION public.generate_trc_number(p_company_id bigint, p_branch_id bigint, p_source character varying DEFAULT 'ARS'::character varying, p_date date DEFAULT NULL)
 RETURNS character varying
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_company_code public.companies.code%TYPE;
    v_branch_shortname public.branches.short_name%TYPE;
    v_prefix TEXT;
    v_period VARCHAR(4);
    v_next_number INTEGER;
BEGIN
    -- Get company code
    SELECT code
    INTO v_company_code
    FROM public.companies
    WHERE id = p_company_id
      AND deleted_at IS NULL;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Company ID % not found.', p_company_id;
    END IF;

    -- Branch must belong to the company
    SELECT short_name
    INTO v_branch_shortname
    FROM public.branches
    WHERE company_id = p_company_id
      AND id = p_branch_id;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Branch ID % not found in this company.', p_branch_id USING HINT = 'branch_id';
    END IF;

    v_prefix := upper(v_company_code || v_branch_shortname);

    -- YYMM, in Jakarta time unless a date is given
    v_period := TO_CHAR(COALESCE(p_date, (now() AT TIME ZONE 'Asia/Jakarta')::date), 'YYMM');

    -- Lock per prefix and month, so two inserts can't get the same number
    PERFORM pg_advisory_xact_lock(
        hashtextextended('trackings:' || v_prefix || ':' || v_period, 0)
    );

    -- Next number, starting from 0000
    SELECT COALESCE(MAX(RIGHT(trc_number, 4)::INTEGER), -1) + 1
    INTO v_next_number
    FROM public.trackings
    WHERE trc_number ~ ('^' || v_prefix || '/' || v_period || '/[0-9]{4}$');

    IF v_next_number > 9999 THEN
        RAISE EXCEPTION 'TRC sequence exceeded for %/%.', v_prefix, v_period;
    END IF;

    RETURN v_prefix || '/' || v_period || '/' || LPAD(v_next_number::TEXT, 4, '0');
END;
$function$
;
