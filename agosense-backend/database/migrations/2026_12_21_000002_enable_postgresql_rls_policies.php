<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION public.fn_current_app_user_id()
RETURNS bigint
LANGUAGE sql
STABLE
AS $$
    SELECT NULLIF(current_setting('app.current_user_id', true), '')::bigint
$$;

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'agosense_admin_role') THEN
        CREATE ROLE agosense_admin_role NOLOGIN;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'agosense_viewer_staff') THEN
        CREATE ROLE agosense_viewer_staff NOLOGIN;
    END IF;
END
$$;

GRANT USAGE ON SCHEMA public TO agosense_admin_role, agosense_viewer_staff;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO agosense_admin_role;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO agosense_admin_role;

GRANT SELECT ON public.stations, public.sensor_readings, public.alerts, public.daily_sensor_summaries TO agosense_viewer_staff;
GRANT SELECT, INSERT ON public.field_reports TO agosense_viewer_staff;
GRANT SELECT ON public.users TO agosense_viewer_staff;
REVOKE DELETE ON public.stations, public.sensor_readings FROM agosense_viewer_staff;

ALTER TABLE public.stations ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.sensor_readings ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.alerts ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.users ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.field_reports ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.daily_sensor_summaries ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.personal_access_tokens ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.sessions ENABLE ROW LEVEL SECURITY;

CREATE POLICY agosense_admin_full ON public.stations FOR ALL TO agosense_admin_role USING (true) WITH CHECK (true);
CREATE POLICY agosense_admin_full ON public.sensor_readings FOR ALL TO agosense_admin_role USING (true) WITH CHECK (true);
CREATE POLICY agosense_admin_full ON public.alerts FOR ALL TO agosense_admin_role USING (true) WITH CHECK (true);
CREATE POLICY agosense_admin_full ON public.users FOR ALL TO agosense_admin_role USING (true) WITH CHECK (true);
CREATE POLICY agosense_admin_full ON public.field_reports FOR ALL TO agosense_admin_role USING (true) WITH CHECK (true);
CREATE POLICY agosense_admin_full ON public.daily_sensor_summaries FOR ALL TO agosense_admin_role USING (true) WITH CHECK (true);
CREATE POLICY agosense_admin_full ON public.personal_access_tokens FOR ALL TO agosense_admin_role USING (true) WITH CHECK (true);
CREATE POLICY agosense_admin_full ON public.sessions FOR ALL TO agosense_admin_role USING (true) WITH CHECK (true);

CREATE POLICY agosense_viewer_select ON public.stations FOR SELECT TO agosense_viewer_staff USING (true);
CREATE POLICY agosense_viewer_select ON public.sensor_readings FOR SELECT TO agosense_viewer_staff USING (true);
CREATE POLICY agosense_viewer_select ON public.alerts FOR SELECT TO agosense_viewer_staff USING (true);
CREATE POLICY agosense_viewer_select ON public.daily_sensor_summaries FOR SELECT TO agosense_viewer_staff USING (true);
CREATE POLICY agosense_viewer_field_reports_select ON public.field_reports FOR SELECT TO agosense_viewer_staff USING (user_id = public.fn_current_app_user_id());
CREATE POLICY agosense_viewer_field_reports_insert ON public.field_reports FOR INSERT TO agosense_viewer_staff WITH CHECK (user_id = public.fn_current_app_user_id());
CREATE POLICY agosense_viewer_users_select ON public.users FOR SELECT TO agosense_viewer_staff USING (id = public.fn_current_app_user_id());
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
DROP POLICY IF EXISTS agosense_admin_full ON public.stations;
DROP POLICY IF EXISTS agosense_admin_full ON public.sensor_readings;
DROP POLICY IF EXISTS agosense_admin_full ON public.alerts;
DROP POLICY IF EXISTS agosense_admin_full ON public.users;
DROP POLICY IF EXISTS agosense_admin_full ON public.field_reports;
DROP POLICY IF EXISTS agosense_admin_full ON public.daily_sensor_summaries;
DROP POLICY IF EXISTS agosense_admin_full ON public.personal_access_tokens;
DROP POLICY IF EXISTS agosense_admin_full ON public.sessions;

DROP POLICY IF EXISTS agosense_viewer_select ON public.stations;
DROP POLICY IF EXISTS agosense_viewer_select ON public.sensor_readings;
DROP POLICY IF EXISTS agosense_viewer_select ON public.alerts;
DROP POLICY IF EXISTS agosense_viewer_select ON public.daily_sensor_summaries;
DROP POLICY IF EXISTS agosense_viewer_field_reports_select ON public.field_reports;
DROP POLICY IF EXISTS agosense_viewer_field_reports_insert ON public.field_reports;
DROP POLICY IF EXISTS agosense_viewer_users_select ON public.users;

ALTER TABLE public.stations DISABLE ROW LEVEL SECURITY;
ALTER TABLE public.sensor_readings DISABLE ROW LEVEL SECURITY;
ALTER TABLE public.alerts DISABLE ROW LEVEL SECURITY;
ALTER TABLE public.users DISABLE ROW LEVEL SECURITY;
ALTER TABLE public.field_reports DISABLE ROW LEVEL SECURITY;
ALTER TABLE public.daily_sensor_summaries DISABLE ROW LEVEL SECURITY;
ALTER TABLE public.personal_access_tokens DISABLE ROW LEVEL SECURITY;
ALTER TABLE public.sessions DISABLE ROW LEVEL SECURITY;

REVOKE ALL PRIVILEGES ON ALL TABLES IN SCHEMA public FROM agosense_admin_role, agosense_viewer_staff;
REVOKE ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public FROM agosense_admin_role, agosense_viewer_staff;
REVOKE USAGE ON SCHEMA public FROM agosense_admin_role, agosense_viewer_staff;

DROP FUNCTION IF EXISTS public.fn_current_app_user_id();
DROP ROLE IF EXISTS agosense_admin_role;
DROP ROLE IF EXISTS agosense_viewer_staff;
SQL);
    }
};