-- Ejecutar en SQL Editor como administrador del proyecto.
begin;

-- Las lecturas anteriores quedan con hora desconocida hasta el siguiente envío real.
alter table public.lecturas_actuales
  add column if not exists actualizado_en timestamptz;

create or replace function public.monitor_marcar_recepcion()
returns trigger
language plpgsql
set search_path = ''
as $$
begin
  new.actualizado_en := pg_catalog.statement_timestamp();
  return new;
end;
$$;

drop trigger if exists monitor_marcar_recepcion on public.lecturas_actuales;
create trigger monitor_marcar_recepcion
before insert or update on public.lecturas_actuales
for each row execute function public.monitor_marcar_recepcion();

revoke all on function public.monitor_marcar_recepcion() from public, anon, authenticated;

-- El administrador autoriza explícitamente a cada cuenta.
create table if not exists public.monitor_usuarios (
  usuario_id uuid primary key references auth.users(id) on delete cascade
);
alter table public.monitor_usuarios enable row level security;
revoke all on public.monitor_usuarios from public, anon, authenticated;
grant select on public.monitor_usuarios to authenticated;

drop policy if exists monitor_ver_propia_autorizacion on public.monitor_usuarios;
create policy monitor_ver_propia_autorizacion on public.monitor_usuarios
for select to authenticated using (usuario_id = (select auth.uid()));

alter table public.lecturas_actuales enable row level security;
alter table public.lecturas_historial enable row level security;

revoke select, insert, update, delete on public.lecturas_actuales from public, anon, authenticated;
revoke select, insert, update, delete on public.lecturas_historial from public, anon, authenticated;
grant select on public.lecturas_actuales, public.lecturas_historial to authenticated;

drop policy if exists monitor_actual_lectura on public.lecturas_actuales;
create policy monitor_actual_lectura on public.lecturas_actuales
for select to authenticated using (true);

drop policy if exists monitor_actual_autorizados on public.lecturas_actuales;
create policy monitor_actual_autorizados on public.lecturas_actuales
as restrictive for select to authenticated
using (exists (select 1 from public.monitor_usuarios where usuario_id = (select auth.uid())));

drop policy if exists monitor_historial_lectura on public.lecturas_historial;
create policy monitor_historial_lectura on public.lecturas_historial
for select to authenticated using (true);

drop policy if exists monitor_historial_autorizados on public.lecturas_historial;
create policy monitor_historial_autorizados on public.lecturas_historial
as restrictive for select to authenticated
using (exists (select 1 from public.monitor_usuarios where usuario_id = (select auth.uid())));

-- Los datos para las gráficas se agrupan por hora de recepción.
-- Esta función se ejecuta con los permisos del usuario y respeta RLS.
create or replace function public.monitor_series(
  p_dispositivo_id text,
  p_desde timestamptz,
  p_hasta timestamptz,
  p_intervalo_segundos integer
)
returns table (
  registrado_en timestamptz,
  temperatura_c numeric,
  humedad_porcentaje numeric,
  muestras bigint
)
language sql
stable
security invoker
set search_path = ''
as $$
  select
    pg_catalog.date_bin(
      pg_catalog.make_interval(secs => greatest(60, least(p_intervalo_segundos, 86400))),
      h.registrado_en, p_desde
    ) as periodo,
    pg_catalog.avg(h.temperatura_c) filter (where h.dht_ok),
    pg_catalog.avg(h.humedad_porcentaje) filter (where h.dht_ok),
    pg_catalog.count(*)
  from public.lecturas_historial as h
  where h.dispositivo_id = p_dispositivo_id
    and h.registrado_en >= greatest(p_desde, p_hasta - interval '30 days')
    and h.registrado_en < p_hasta
  group by 1
  order by 1;
$$;

revoke all on function public.monitor_series(text, timestamptz, timestamptz, integer) from public, anon, authenticated;
grant execute on function public.monitor_series(text, timestamptz, timestamptz, integer) to authenticated;

notify pgrst, 'reload schema';

commit;

-- Tras crear o identificar la cuenta en Authentication → Users, sustituir
-- el correo y ejecutar estas cuatro líneas sin los guiones del comentario.
-- insert into public.monitor_usuarios (usuario_id)
-- select id from auth.users
-- where lower(email) = lower('tu-correo@ejemplo.com') and email_confirmed_at is not null
-- on conflict (usuario_id) do nothing;
