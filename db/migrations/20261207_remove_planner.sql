-- 2026-12-07: remove the Planner (yearly print/sales calendar, "Naptár") and
-- the older Flatplan article planner (design.php / flatplan_planner).
-- Applied live on production (nyomadake_intra, trk.colorcom.hu) 2026-12-07.
-- Backup taken first: /root/planner-removal-20261207.sql(.gz).
--
-- Deliberately NOT dropped: accounts.calendarGroup, accounts.showDays,
-- accounts.plannerpub and magazines.calendarGroup. Both tables are read with
-- SELECT * and indexed by position all over the app ($user[0][37] etc.), so
-- dropping a column in the middle would shift every later index. Nothing
-- reads or writes them any more; drop them once those positional reads have
-- been converted to named keys.

DROP TABLE IF EXISTS calendar_post;
DROP TABLE IF EXISTS calendar_events;
DROP TABLE IF EXISTS calendar_holidays;
DROP TABLE IF EXISTS calendar_groups;
DROP TABLE IF EXISTS calendar_settings;
DROP TABLE IF EXISTS calendar_counters;
DROP TABLE IF EXISTS calendar_reminder;
DROP TABLE IF EXISTS marquard_calendar;
DROP TABLE IF EXISTS tasklist;
DROP TABLE IF EXISTS flatplan_planner;
DROP TABLE IF EXISTS flatplan_articletypes;
DROP TABLE IF EXISTS flatplan_files;

-- user_groups is safe to alter: rights are read by column name and saved by
-- walking INFORMATION_SCHEMA.COLUMNS (accountsApply.php), never by position
-- beyond id/name/publisher. These four sit near the end of the table anyway.
ALTER TABLE user_groups
  DROP COLUMN accounts_addPlannerGroup,
  DROP COLUMN accounts_removePlannerGroup,
  DROP COLUMN calendar_realdates,
  DROP COLUMN task_lists;
