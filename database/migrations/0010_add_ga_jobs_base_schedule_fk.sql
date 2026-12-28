-- 0010_add_ga_jobs_base_schedule_fk.sql
-- Memutus siklus FK ga_jobs <-> schedules untuk referensi jadwal acuan Lock saat GA ulang

ALTER TABLE ga_jobs
  ADD CONSTRAINT fk_ga_jobs_base_schedule_id
    FOREIGN KEY (base_schedule_id) REFERENCES schedules (id)
    ON DELETE SET NULL;
