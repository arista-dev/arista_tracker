<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Auto-generates trackings.trc_number as TRC/{company code}/{YYMMDD}/{0001}.
 *
 * - The counter restarts at 0001 every day, per company.
 * - The date is today's date in Asia/Jakarta, whatever the server timezone is.
 * - Safe with many users saving at once: the counter row is locked while it
 *   is incremented, and it rolls back with the insert, so numbers have no gaps
 *   or duplicates.
 * - A trc_number given explicitly on insert is kept as it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trc_number_counters', function (Blueprint $table) {
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->date('period');
            $table->unsignedInteger('last_number')->default(0);
            $table->primary(['company_id', 'period']);
        });

        // next_trc_number(company_id, date) -> 'TRC/AEN/261215/0044'
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION next_trc_number(p_company_id bigint, p_date date)
            RETURNS varchar
            LANGUAGE plpgsql
            AS $$
            DECLARE
                v_code varchar;
                v_no   integer;
            BEGIN
                SELECT code INTO v_code FROM companies WHERE id = p_company_id;
                IF v_code IS NULL THEN
                    RAISE EXCEPTION 'next_trc_number: company % not found', p_company_id;
                END IF;

                INSERT INTO trc_number_counters (company_id, period, last_number)
                VALUES (p_company_id, p_date, 1)
                ON CONFLICT (company_id, period)
                DO UPDATE SET last_number = trc_number_counters.last_number + 1
                RETURNING last_number INTO v_no;

                -- 4 digits, but never cut off past 9999
                RETURN 'TRC/' || v_code || '/' || to_char(p_date, 'YYMMDD') || '/'
                    || lpad(v_no::text, greatest(4, length(v_no::text)), '0');
            END;
            $$;
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION trackings_set_trc_number()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                IF NEW.trc_number IS NULL OR NEW.trc_number = '' THEN
                    NEW.trc_number := next_trc_number(NEW.company_id, (now() AT TIME ZONE 'Asia/Jakarta')::date);
                END IF;
                RETURN NEW;
            END;
            $$;
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trackings_trc_number
            BEFORE INSERT ON trackings
            FOR EACH ROW EXECUTE FUNCTION trackings_set_trc_number();
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trackings_trc_number ON trackings');
        DB::unprepared('DROP FUNCTION IF EXISTS trackings_set_trc_number()');
        DB::unprepared('DROP FUNCTION IF EXISTS next_trc_number(bigint, date)');
        Schema::dropIfExists('trc_number_counters');
    }
};
