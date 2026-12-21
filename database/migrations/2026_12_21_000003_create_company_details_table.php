<?php

use App\Models\Menu;
use App\Support\DatabaseFunctions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Partner links between internal and external companies.
 *
 * company_details.company_id         = the internal company (AJL, AEN, ...)
 * company_details.partner_company_id = the external partner (KDL, GRB, ...)
 * A partner may be linked to one or several internal companies. A tracking of a partner's
 * track set may only be worked at a branch of a linked (active) internal company.
 *
 * companies.parent_id is now the internal group tree only: external companies have no parent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies');           // internal
            $table->foreignId('partner_company_id')->constrained('companies');   // external
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement('ALTER TABLE company_details ADD CONSTRAINT company_details_not_self CHECK (company_id <> partner_company_id)');
        DB::statement('CREATE UNIQUE INDEX company_details_pair_unique ON company_details (company_id, partner_company_id) WHERE deleted_at IS NULL');
        DB::statement('CREATE INDEX company_details_partner_idx ON company_details (partner_company_id) WHERE deleted_at IS NULL');

        // Existing partner links lived in companies.parent_id (external -> internal): move them
        DB::statement("
            INSERT INTO company_details (company_id, partner_company_id, is_active, created_at, updated_at)
            SELECT p.id, c.id, true, NOW(), NOW()
            FROM companies c
            JOIN companies p ON p.id = c.parent_id AND p.company_type = 'internal'
            WHERE c.company_type = 'external'
        ");
        DB::statement("UPDATE companies SET parent_id = NULL WHERE company_type = 'external' AND parent_id IS NOT NULL");

        // Link rows: internal company + external partner, both not deleted
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION public.company_details_rules() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    IF NEW.deleted_at IS NOT NULL THEN
        RETURN NEW;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM public.companies WHERE id = NEW.company_id
            AND company_type = 'internal' AND deleted_at IS NULL) THEN
        RAISE EXCEPTION 'The company must be an internal company.' USING HINT = 'company_id';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM public.companies WHERE id = NEW.partner_company_id
            AND company_type = 'external' AND deleted_at IS NULL) THEN
        RAISE EXCEPTION 'The partner must be an external company.' USING HINT = 'partner_company_id';
    END IF;
    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS company_details_rules ON public.company_details;
CREATE TRIGGER company_details_rules
    BEFORE INSERT OR UPDATE ON public.company_details
    FOR EACH ROW EXECUTE FUNCTION public.company_details_rules();

-- companies: parent_id = internal group tree only (no loops); type fixed while linked
CREATE OR REPLACE FUNCTION public.companies_rules() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    IF NEW.parent_id IS NOT NULL THEN
        IF NEW.company_type <> 'internal' THEN
            RAISE EXCEPTION 'An external company has no parent company; link it as a partner instead.' USING HINT = 'parent_id';
        END IF;
        IF NOT EXISTS (SELECT 1 FROM public.companies WHERE id = NEW.parent_id AND company_type = 'internal') THEN
            RAISE EXCEPTION 'The parent company must be an internal company.' USING HINT = 'parent_id';
        END IF;
        IF TG_OP = 'UPDATE' AND EXISTS (
            WITH RECURSIVE up AS (
                SELECT id, parent_id FROM public.companies WHERE id = NEW.parent_id
                UNION
                SELECT c.id, c.parent_id FROM public.companies c JOIN up ON c.id = up.parent_id
            )
            SELECT 1 FROM up WHERE id = NEW.id
        ) THEN
            RAISE EXCEPTION 'A company cannot be placed under itself or one of its own children.' USING HINT = 'parent_id';
        END IF;
    END IF;

    IF TG_OP = 'UPDATE' AND NEW.company_type IS DISTINCT FROM OLD.company_type THEN
        IF EXISTS (SELECT 1 FROM public.company_details
                WHERE (company_id = NEW.id OR partner_company_id = NEW.id) AND deleted_at IS NULL) THEN
            RAISE EXCEPTION 'Remove the partner links before changing the company type.' USING HINT = 'company_type';
        END IF;
        IF EXISTS (SELECT 1 FROM public.companies WHERE parent_id = NEW.id AND deleted_at IS NULL) THEN
            RAISE EXCEPTION 'This company has child companies.' USING HINT = 'company_type';
        END IF;
    END IF;
    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS companies_rules ON public.companies;
CREATE TRIGGER companies_rules
    BEFORE INSERT OR UPDATE OF parent_id, company_type ON public.companies
    FOR EACH ROW EXECUTE FUNCTION public.companies_rules();
SQL);

        // Permission for the new screen: whoever may manage users may manage companies
        DB::statement("
            INSERT INTO role_permission (role_id, permission)
            SELECT DISTINCT role_id, 'config.company' FROM role_permission WHERE permission = 'config.user'
            ON CONFLICT (role_id, permission) DO NOTHING
        ");

        // Menu: Configuration > Master Company (before Master User)
        $config = DB::table('menus')->whereNull('parent_id')->whereRaw("lower(title) = 'configuration'")->where('deleted', false)->first();
        if ($config && ! DB::table('menus')->where('route_name', 'configuration.company')->exists()) {
            DB::table('menus')->insert([
                'parent_id' => $config->id,
                'title' => 'Master Company',
                'route_name' => 'configuration.company',
                'active_routes' => 'configuration.company*',
                'permissions' => json_encode(['config.company']),
                'sort_order' => 5,
                'deleted' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        // Master User: keep it highlighted on its add / edit pages too
        DB::table('menus')->where('route_name', 'configuration.user')->update(['active_routes' => 'configuration.user*']);
        Menu::clearCache();

        // save_tracking / update_tracking now check the partner link (database/sql/company_partner.sql)
        DatabaseFunctions::installAll();
    }

    public function down(): void
    {
        DB::unprepared('
            DROP TRIGGER IF EXISTS companies_rules ON public.companies;
            DROP FUNCTION IF EXISTS public.companies_rules();
            DROP TRIGGER IF EXISTS company_details_rules ON public.company_details;
            DROP FUNCTION IF EXISTS public.company_details_rules();
        ');

        // Back to parent_id: the first link of each partner
        DB::statement('
            UPDATE companies c SET parent_id = d.company_id
            FROM (SELECT DISTINCT ON (partner_company_id) partner_company_id, company_id
                  FROM company_details WHERE deleted_at IS NULL ORDER BY partner_company_id, id) d
            WHERE c.id = d.partner_company_id
        ');

        DB::table('menus')->where('route_name', 'configuration.company')->delete();
        DB::table('menus')->where('route_name', 'configuration.user')->update(['active_routes' => null]);
        DB::table('role_permission')->where('permission', 'config.company')->delete();
        Menu::clearCache();

        // Note: save_tracking / update_tracking call company_can_work_for(). After a rollback,
        // install the previous database/sql files again (php artisan tracking:install-sql).
        DB::unprepared('DROP FUNCTION IF EXISTS public.company_can_work_for(bigint, bigint)');
        Schema::dropIfExists('company_details');
    }
};
