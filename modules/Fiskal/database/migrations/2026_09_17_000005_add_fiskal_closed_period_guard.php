<?php

namespace Modules\Fiskal\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Database-level enforcement of closed fiscal periods.
 *
 * The application already refuses these writes (see DayEntryObserver), but a
 * closed period is an accounting statement: it has to hold for anything that
 * reaches the table, including tinker, a seeder or a raw query. Triggers are
 * written per driver because the abort mechanism differs.
 *
 * The DELETE guard deliberately stands down when the owning user row is gone,
 * so deleting a user still cascades its day entries away.
 */
return new class extends Migration
{
    private const MESSAGE = 'Fiscal period closed';

    public function up(): void
    {
        match ($this->driver()) {
            'sqlite' => $this->createSqliteTriggers(),
            'mysql', 'mariadb' => $this->createMySqlTriggers(),
            'pgsql' => $this->createPostgresTriggers(),
            default => null,
        };
    }

    public function down(): void
    {
        match ($this->driver()) {
            'sqlite', 'mysql', 'mariadb' => $this->dropTriggers(),
            'pgsql' => $this->dropPostgresTriggers(),
            default => null,
        };
    }

    private function driver(): string
    {
        return Schema::getConnection()->getDriverName();
    }

    /**
     * Predicate: the given date column falls inside one of the user's closures.
     */
    private function closureExists(string $row): string
    {
        return "EXISTS (
            SELECT 1 FROM fiskal_fiscal_closures c
            WHERE c.user_id = {$row}.user_id
              AND {$row}.date >= c.period_start
              AND {$row}.date <= c.period_end
        )";
    }

    private function createSqliteTriggers(): void
    {
        $message = self::MESSAGE;

        DB::unprepared("
            CREATE TRIGGER fiskal_day_entries_closed_insert
            BEFORE INSERT ON fiskal_day_entries
            FOR EACH ROW WHEN {$this->closureExists('NEW')}
            BEGIN SELECT RAISE(ABORT, '{$message}'); END;
        ");

        DB::unprepared("
            CREATE TRIGGER fiskal_day_entries_closed_update
            BEFORE UPDATE ON fiskal_day_entries
            FOR EACH ROW WHEN {$this->closureExists('NEW')} OR {$this->closureExists('OLD')}
            BEGIN SELECT RAISE(ABORT, '{$message}'); END;
        ");

        DB::unprepared("
            CREATE TRIGGER fiskal_day_entries_closed_delete
            BEFORE DELETE ON fiskal_day_entries
            FOR EACH ROW WHEN {$this->closureExists('OLD')}
                AND EXISTS (SELECT 1 FROM users u WHERE u.id = OLD.user_id)
            BEGIN SELECT RAISE(ABORT, '{$message}'); END;
        ");
    }

    private function createMySqlTriggers(): void
    {
        $abort = "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '".self::MESSAGE."';";

        DB::unprepared("
            CREATE TRIGGER fiskal_day_entries_closed_insert
            BEFORE INSERT ON fiskal_day_entries
            FOR EACH ROW
            BEGIN IF {$this->closureExists('NEW')} THEN {$abort} END IF; END
        ");

        DB::unprepared("
            CREATE TRIGGER fiskal_day_entries_closed_update
            BEFORE UPDATE ON fiskal_day_entries
            FOR EACH ROW
            BEGIN IF {$this->closureExists('NEW')} OR {$this->closureExists('OLD')} THEN {$abort} END IF; END
        ");

        DB::unprepared("
            CREATE TRIGGER fiskal_day_entries_closed_delete
            BEFORE DELETE ON fiskal_day_entries
            FOR EACH ROW
            BEGIN
                IF {$this->closureExists('OLD')}
                   AND EXISTS (SELECT 1 FROM users u WHERE u.id = OLD.user_id) THEN {$abort} END IF;
            END
        ");
    }

    private function createPostgresTriggers(): void
    {
        $message = self::MESSAGE;

        DB::unprepared("
            CREATE OR REPLACE FUNCTION fiskal_reject_closed_day_entry() RETURNS trigger AS \$\$
            BEGIN
                IF TG_OP <> 'INSERT' AND {$this->closureExists('OLD')} THEN
                    IF TG_OP = 'DELETE' AND NOT EXISTS (SELECT 1 FROM users u WHERE u.id = OLD.user_id) THEN
                        RETURN OLD;
                    END IF;
                    RAISE EXCEPTION '{$message}';
                END IF;

                IF TG_OP <> 'DELETE' AND {$this->closureExists('NEW')} THEN
                    RAISE EXCEPTION '{$message}';
                END IF;

                IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;

                RETURN NEW;
            END;
            \$\$ LANGUAGE plpgsql;
        ");

        foreach (['insert' => 'INSERT', 'update' => 'UPDATE', 'delete' => 'DELETE'] as $suffix => $event) {
            DB::unprepared("
                CREATE TRIGGER fiskal_day_entries_closed_{$suffix}
                BEFORE {$event} ON fiskal_day_entries
                FOR EACH ROW EXECUTE FUNCTION fiskal_reject_closed_day_entry();
            ");
        }
    }

    private function dropTriggers(): void
    {
        foreach (['insert', 'update', 'delete'] as $suffix) {
            DB::unprepared("DROP TRIGGER IF EXISTS fiskal_day_entries_closed_{$suffix}");
        }
    }

    private function dropPostgresTriggers(): void
    {
        foreach (['insert', 'update', 'delete'] as $suffix) {
            DB::unprepared("DROP TRIGGER IF EXISTS fiskal_day_entries_closed_{$suffix} ON fiskal_day_entries");
        }

        DB::unprepared('DROP FUNCTION IF EXISTS fiskal_reject_closed_day_entry()');
    }
};
